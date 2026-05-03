<?php

namespace KanboardTests\units\Controller;

use Kanboard\Controller\TaskBulkMoveColumnController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Security\Role;
use Kanboard\Model\ColumnModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectRoleModel;
use Kanboard\Model\ProjectRoleRestrictionModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskFinderModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;

class TaskBulkMoveColumnControllerTest extends Base
{
    private function createTestUserAndProject()
    {
        $userModel = new UserModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);

        $userId = $userModel->create(array('username' => 'testuser', 'password' => 'password'));
        $this->assertNotFalse($userId);

        $projectId = $projectModel->create(array('name' => 'Test Project'));
        $this->assertEquals(1, $projectId);

        $taskId1 = $taskCreationModel->create(array('project_id' => $projectId, 'title' => 'Test Task 1'));
        $this->assertEquals(1, $taskId1);

        $taskId2 = $taskCreationModel->create(array('project_id' => $projectId, 'title' => 'Test Task 2'));
        $this->assertEquals(2, $taskId2);

        return array($userId, $projectId, $taskId1, $taskId2);
    }

    private function setupRequestForSave($projectId, $taskIds, $columnId, $swimlaneId = 0, $csrfToken = '')
    {
        $getParams = array(
            'project_id' => $projectId,
        );

        $postParams = array(
            'task_ids' => implode(',', $taskIds),
            'column_id' => $columnId,
            'swimlane_id' => $swimlaneId,
        );

        if ($csrfToken !== '') {
            $postParams['csrf_token'] = $csrfToken;
        }

        $this->container['request'] = new Request(
            $this->container,
            array(),
            $getParams,
            $postParams
        );
    }

    public function testBulkMoveWithCustomRoleAndMoveRestrictionShouldBeDenied()
    {
        list($userId, $projectId, $taskId1, $taskId2) = $this->createTestUserAndProject();

        $projectRoleModel = new ProjectRoleModel($this->container);
        $projectRoleRestrictionModel = new ProjectRoleRestrictionModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);
        $columnModel = new ColumnModel($this->container);

        $roleId = $projectRoleModel->create($projectId, 'Restricted Role');
        $this->assertEquals(1, $roleId);

        $this->assertTrue($projectUserRoleModel->addUser($projectId, $userId, 'Restricted Role'));

        $this->assertEquals(1, $projectRoleRestrictionModel->create(
            $projectId,
            $roleId,
            ProjectRoleRestrictionModel::RULE_TASK_MOVE
        ));

        $columns = $columnModel->getList($projectId);
        $this->assertCount(4, $columns);
        $columnIds = array_keys($columns);
        $srcColumnId = $columnIds[0];
        $dstColumnId = $columnIds[1];

        $task1 = $taskFinderModel->getById($taskId1);
        $task2 = $taskFinderModel->getById($taskId2);
        $this->assertEquals($srcColumnId, $task1['column_id']);
        $this->assertEquals($srcColumnId, $task2['column_id']);

        $user = $this->container['userModel']->getById($userId);
        $this->container['userSession']->initialize($user);

        $csrfToken = $this->container['token']->getCSRFToken();
        $this->setupRequestForSave($projectId, array($taskId1, $taskId2), $dstColumnId, 0, $csrfToken);

        $this->expectException(AccessForbiddenException::class);

        $controller = new TaskBulkMoveColumnController($this->container);
        $controller->save();
    }

    public function testBulkMoveWithProjectMemberShouldBeAllowed()
    {
        list($userId, $projectId, $taskId1, $taskId2) = $this->createTestUserAndProject();

        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);
        $columnModel = new ColumnModel($this->container);
        $taskPositionModel = $this->container['taskPositionModel'];

        $this->assertTrue($projectUserRoleModel->addUser($projectId, $userId, Role::PROJECT_MEMBER));

        $columns = $columnModel->getList($projectId);
        $columnIds = array_keys($columns);
        $srcColumnId = $columnIds[0];
        $dstColumnId = $columnIds[1];

        $task1 = $taskFinderModel->getById($taskId1);
        $task2 = $taskFinderModel->getById($taskId2);
        $this->assertEquals($srcColumnId, $task1['column_id']);
        $this->assertEquals($srcColumnId, $task2['column_id']);

        $user = $this->container['userModel']->getById($userId);
        $this->container['userSession']->initialize($user);

        $result1 = $taskPositionModel->moveBottom($projectId, $taskId1, 0, $dstColumnId);
        $result2 = $taskPositionModel->moveBottom($projectId, $taskId2, 0, $dstColumnId);

        $this->assertTrue($result1);
        $this->assertTrue($result2);

        $task1 = $taskFinderModel->getById($taskId1);
        $task2 = $taskFinderModel->getById($taskId2);
        $this->assertEquals($dstColumnId, $task1['column_id']);
        $this->assertEquals($dstColumnId, $task2['column_id']);
    }

    public function testBulkMoveWithAdminShouldBeAllowed()
    {
        list(, $projectId, $taskId1, $taskId2) = $this->createTestUserAndProject();

        $taskFinderModel = new TaskFinderModel($this->container);
        $columnModel = new ColumnModel($this->container);
        $taskPositionModel = $this->container['taskPositionModel'];

        $columns = $columnModel->getList($projectId);
        $columnIds = array_keys($columns);
        $srcColumnId = $columnIds[0];
        $dstColumnId = $columnIds[1];

        $task1 = $taskFinderModel->getById($taskId1);
        $task2 = $taskFinderModel->getById($taskId2);
        $this->assertEquals($srcColumnId, $task1['column_id']);
        $this->assertEquals($srcColumnId, $task2['column_id']);

        $admin = $this->container['userModel']->getById(1);
        $this->container['userSession']->initialize($admin);

        $result1 = $taskPositionModel->moveBottom($projectId, $taskId1, 0, $dstColumnId);
        $result2 = $taskPositionModel->moveBottom($projectId, $taskId2, 0, $dstColumnId);

        $this->assertTrue($result1);
        $this->assertTrue($result2);

        $task1 = $taskFinderModel->getById($taskId1);
        $task2 = $taskFinderModel->getById($taskId2);
        $this->assertEquals($dstColumnId, $task1['column_id']);
        $this->assertEquals($dstColumnId, $task2['column_id']);
    }
}
