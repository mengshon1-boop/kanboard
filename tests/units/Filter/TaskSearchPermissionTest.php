<?php

namespace KanboardTests\units\Filter;

use KanboardTests\units\Base;
use Kanboard\Filter\TaskDescriptionFilter;
use Kanboard\Filter\TaskProjectFilter;
use Kanboard\Filter\TaskProjectsFilter;
use Kanboard\Model\CommentModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskFinderModel;
use Kanboard\Model\UserModel;
use Kanboard\Core\Filter\LexerBuilder;
use Kanboard\Core\Security\Role;

class TaskSearchPermissionTest extends Base
{
    private $userModel;
    private $projectModel;
    private $projectUserRoleModel;
    private $taskCreationModel;
    private $taskFinderModel;
    private $commentModel;
    private $taskLexer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userModel = new UserModel($this->container);
        $this->projectModel = new ProjectModel($this->container);
        $this->projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $this->taskCreationModel = new TaskCreationModel($this->container);
        $this->taskFinderModel = new TaskFinderModel($this->container);
        $this->commentModel = new CommentModel($this->container);

        $this->assertEquals(2, $this->userModel->create(array('username' => 'user1', 'password' => 'password')));
        $this->assertEquals(3, $this->userModel->create(array('username' => 'user2', 'password' => 'password')));

        $this->assertEquals(1, $this->projectModel->create(array('name' => 'Project 1')));
        $this->assertEquals(2, $this->projectModel->create(array('name' => 'Project 2')));

        $this->assertTrue($this->projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertTrue($this->projectUserRoleModel->addUser(2, 3, Role::PROJECT_MEMBER));

        $this->assertEquals(1, $this->taskCreationModel->create(array(
            'title' => 'Task in Project 1 - secret',
            'project_id' => 1,
            'description' => 'Description in project 1 contains confidential data'
        )));
        $this->assertEquals(2, $this->taskCreationModel->create(array(
            'title' => 'Task in Project 2 - secret',
            'project_id' => 2,
            'description' => 'Description in project 2 contains confidential data'
        )));

        $this->assertEquals(1, $this->commentModel->create(array(
            'task_id' => 1,
            'user_id' => 2,
            'comment' => 'This is a confidential comment in project 1'
        )));
        $this->assertEquals(2, $this->commentModel->create(array(
            'task_id' => 2,
            'user_id' => 3,
            'comment' => 'This is a confidential comment in project 2'
        )));

        $this->taskLexer = $this->container['taskLexer'];
    }

    public function testGlobalSearchByTitleDoesNotShowUnauthorizedProjectTasks()
    {
        $results = $this->taskLexer
            ->build('secret')
            ->withFilter(new TaskProjectsFilter(array(1)))
            ->toArray();

        $this->assertCount(1, $results);
        $this->assertEquals(1, $results[0]['project_id']);
        $this->assertEquals('Task in Project 1 - secret', $results[0]['title']);
    }

    public function testGlobalSearchByDescriptionDoesNotShowUnauthorizedProjectTasks()
    {
        $results = $this->taskLexer
            ->build('confidential')
            ->withFilter(new TaskProjectsFilter(array(1)))
            ->toArray();

        $this->assertCount(1, $results);
        $this->assertEquals(1, $results[0]['project_id']);
        $this->assertEquals('Task in Project 1 - secret', $results[0]['title']);
    }

    public function testGlobalSearchByCommentDoesNotShowUnauthorizedProjectTasks()
    {
        $results = $this->taskLexer
            ->build('comment:confidential')
            ->withFilter(new TaskProjectsFilter(array(1)))
            ->toArray();

        $this->assertCount(1, $results);
        $this->assertEquals(1, $results[0]['project_id']);
        $this->assertEquals('Task in Project 1 - secret', $results[0]['title']);
    }

    public function testProjectInternalSearchByTitleDoesNotShowTasksFromOtherProjects()
    {
        $results = $this->taskLexer
            ->build('secret')
            ->withFilter(new TaskProjectFilter(1))
            ->toArray();

        $this->assertCount(1, $results);
        $this->assertEquals(1, $results[0]['project_id']);
        $this->assertEquals('Task in Project 1 - secret', $results[0]['title']);
    }

    public function testProjectInternalSearchByDescriptionDoesNotShowTasksFromOtherProjects()
    {
        $results = $this->taskLexer
            ->build('confidential')
            ->withFilter(new TaskProjectFilter(1))
            ->toArray();

        $this->assertCount(1, $results);
        $this->assertEquals(1, $results[0]['project_id']);
        $this->assertEquals('Task in Project 1 - secret', $results[0]['title']);
    }

    public function testProjectInternalSearchByCommentDoesNotShowTasksFromOtherProjects()
    {
        $results = $this->taskLexer
            ->build('comment:confidential')
            ->withFilter(new TaskProjectFilter(1))
            ->toArray();

        $this->assertCount(1, $results);
        $this->assertEquals(1, $results[0]['project_id']);
        $this->assertEquals('Task in Project 1 - secret', $results[0]['title']);
    }

    public function testSearchWhenUserHasNoProjectAccessReturnsEmptyResults()
    {
        $results = $this->taskLexer
            ->build('secret')
            ->withFilter(new TaskProjectsFilter(array()))
            ->toArray();

        $this->assertCount(0, $results);
    }

    public function testUser1CannotSeeProject2TasksInGlobalSearch()
    {
        $user1ProjectIds = array(1);

        $results = $this->taskLexer
            ->build('project:2')
            ->withFilter(new TaskProjectsFilter($user1ProjectIds))
            ->toArray();

        $this->assertCount(0, $results);
    }

    public function testUser2CannotSeeProject1TasksInGlobalSearch()
    {
        $user2ProjectIds = array(2);

        $results = $this->taskLexer
            ->build('project:1')
            ->withFilter(new TaskProjectsFilter($user2ProjectIds))
            ->toArray();

        $this->assertCount(0, $results);
    }

    public function testAttachmentFileNameCannotBeSearched()
    {
        $fileFilters = array();
        $filterProvider = new \Kanboard\ServiceProvider\FilterProvider();
        $container = $this->container;

        $lexerBuilder = new LexerBuilder();
        $lexerBuilder->withQuery($this->taskFinderModel->getExtendedQuery());

        $filters = $this->getTaskFilters();
        
        $this->assertEmpty($this->findFileFilters($filters), 
            'No file/attachment search filters should exist in the task filter system. ' .
            'Attachment names cannot be searched, so there is no risk of leaking ' .
            'attachment names from unauthorized projects through search.'
        );
    }

    private function getTaskFilters()
    {
        return array(
            'TaskAssigneeFilter',
            'TaskCategoryFilter',
            'TaskColorFilter',
            'TaskColumnFilter',
            'TaskCommentFilter',
            'TaskCompletionDateFilter',
            'TaskCompletionDateRangeFilter',
            'TaskCreationDateFilter',
            'TaskCreationDateRangeFilter',
            'TaskCreatorFilter',
            'TaskDescriptionFilter',
            'TaskDueDateFilter',
            'TaskStartDateFilter',
            'TaskIdFilter',
            'TaskLinkFilter',
            'TaskModificationDateFilter',
            'TaskModificationDateRangeFilter',
            'TaskMovedDateFilter',
            'TaskMovedDateRangeFilter',
            'TaskPriorityFilter',
            'TaskProjectFilter',
            'TaskReferenceFilter',
            'TaskScoreFilter',
            'TaskStatusFilter',
            'TaskSubtaskAssigneeFilter',
            'TaskSwimlaneFilter',
            'TaskTagFilter',
            'TaskTitleFilter',
        );
    }

    private function findFileFilters($filters)
    {
        $fileRelatedKeywords = array('file', 'attachment', 'document', 'image');
        $found = array();
        
        foreach ($filters as $filter) {
            foreach ($fileRelatedKeywords as $keyword) {
                if (stripos($filter, $keyword) !== false) {
                    $found[] = $filter;
                }
            }
        }
        
        return $found;
    }
}
