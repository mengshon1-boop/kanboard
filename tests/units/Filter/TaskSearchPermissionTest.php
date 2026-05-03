<?php

namespace KanboardTests\units\Filter;

use KanboardTests\units\Base;
use Kanboard\Filter\TaskCommentFilter;
use Kanboard\Filter\TaskProjectsFilter;
use Kanboard\Filter\TaskTitleFilter;
use Kanboard\Model\CommentModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskFinderModel;
use Kanboard\Model\UserModel;
use Kanboard\Core\Security\Role;

class TaskSearchPermissionTest extends Base
{
    public function testGlobalSearchDoesNotShowUnauthorizedProjectTasks()
    {
        $userModel = new UserModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);

        $this->assertEquals(2, $userModel->create(array('username' => 'user1', 'password' => 'password')));
        $this->assertEquals(3, $userModel->create(array('username' => 'user2', 'password' => 'password')));

        $this->assertEquals(1, $projectModel->create(array('name' => 'Project 1')));
        $this->assertEquals(2, $projectModel->create(array('name' => 'Project 2')));

        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertTrue($projectUserRoleModel->addUser(2, 3, Role::PROJECT_MEMBER));

        $this->assertEquals(1, $taskCreationModel->create(array('title' => 'Task in Project 1 - secret', 'project_id' => 1)));
        $this->assertEquals(2, $taskCreationModel->create(array('title' => 'Task in Project 2 - secret', 'project_id' => 2)));

        $query = $taskFinderModel->getExtendedQuery();
        
        $filter = new TaskTitleFilter();
        $filter->withValue('secret');
        $filter->withQuery($query);
        $filter->apply();

        $projectFilter = new TaskProjectsFilter(array(1));
        $projectFilter->withQuery($query);
        $projectFilter->apply();

        $tasks = $query->findAll();
        $this->assertCount(1, $tasks);
        $this->assertEquals(1, $tasks[0]['project_id']);
        $this->assertEquals('Task in Project 1 - secret', $tasks[0]['title']);
    }

    public function testCommentSearchDoesNotShowUnauthorizedProjectTasks()
    {
        $userModel = new UserModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);
        $commentModel = new CommentModel($this->container);

        $this->assertEquals(2, $userModel->create(array('username' => 'user1', 'password' => 'password')));
        $this->assertEquals(3, $userModel->create(array('username' => 'user2', 'password' => 'password')));

        $this->assertEquals(1, $projectModel->create(array('name' => 'Project 1')));
        $this->assertEquals(2, $projectModel->create(array('name' => 'Project 2')));

        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertTrue($projectUserRoleModel->addUser(2, 3, Role::PROJECT_MEMBER));

        $this->assertEquals(1, $taskCreationModel->create(array('title' => 'Task 1', 'project_id' => 1)));
        $this->assertEquals(2, $taskCreationModel->create(array('title' => 'Task 2', 'project_id' => 2)));

        $this->assertEquals(1, $commentModel->create(array(
            'task_id' => 1,
            'user_id' => 2,
            'comment' => 'This is a confidential comment in project 1'
        )));
        $this->assertEquals(2, $commentModel->create(array(
            'task_id' => 2,
            'user_id' => 3,
            'comment' => 'This is a confidential comment in project 2'
        )));

        $query = $taskFinderModel->getExtendedQuery();
        
        $commentFilter = new TaskCommentFilter();
        $commentFilter->setDatabase($this->container['db']);
        $commentFilter->withValue('confidential');
        $commentFilter->withQuery($query);
        $commentFilter->apply();

        $projectFilter = new TaskProjectsFilter(array(1));
        $projectFilter->withQuery($query);
        $projectFilter->apply();

        $tasks = $query->findAll();
        $this->assertCount(1, $tasks);
        $this->assertEquals(1, $tasks[0]['project_id']);
        $this->assertEquals('Task 1', $tasks[0]['title']);
    }

    public function testEmptyProjectListReturnsNoResults()
    {
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);

        $this->assertEquals(1, $projectModel->create(array('name' => 'Project 1')));
        $this->assertEquals(1, $taskCreationModel->create(array('title' => 'Task 1', 'project_id' => 1)));

        $query = $taskFinderModel->getExtendedQuery();
        
        $filter = new TaskTitleFilter();
        $filter->withValue('Task');
        $filter->withQuery($query);
        $filter->apply();

        $projectFilter = new TaskProjectsFilter(array());
        $projectFilter->withQuery($query);
        $projectFilter->apply();

        $tasks = $query->findAll();
        $this->assertCount(0, $tasks);
    }
}
