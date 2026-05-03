<?php

namespace KanboardTests\units\Controller;

use Kanboard\Controller\TaskStatusController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Security\Role;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectRoleModel;
use Kanboard\Model\ProjectRoleRestrictionModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskFinderModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;

class TaskStatusControllerTest extends Base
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

        $taskId = $taskCreationModel->create(array('project_id' => $projectId, 'title' => 'Test Task'));
        $this->assertEquals(1, $taskId);

        return array($userId, $projectId, $taskId);
    }

    private function setupRequest($taskId, $projectId, $confirmation = '', $csrfToken = '')
    {
        $getParams = array(
            'task_id' => $taskId,
            'project_id' => $projectId,
        );

        if ($confirmation !== '') {
            $getParams['confirmation'] = $confirmation;
        }

        $postParams = array();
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

    public function testCloseTaskWithCustomRoleAndOpenCloseRestrictionShouldBeDenied()
    {
        list($userId, $projectId, $taskId) = $this->createTestUserAndProject();

        $projectRoleModel = new ProjectRoleModel($this->container);
        $projectRoleRestrictionModel = new ProjectRoleRestrictionModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);

        $roleId = $projectRoleModel->create($projectId, 'Restricted Role');
        $this->assertEquals(1, $roleId);

        $this->assertTrue($projectUserRoleModel->addUser($projectId, $userId, 'Restricted Role'));

        $this->assertEquals(1, $projectRoleRestrictionModel->create(
            $projectId,
            $roleId,
            ProjectRoleRestrictionModel::RULE_TASK_OPEN_CLOSE
        ));

        $user = $this->container['userModel']->getById($userId);
        $this->container['userSession']->initialize($user);

        $this->setupRequest($taskId, $projectId);

        $task = $taskFinderModel->getById($taskId);
        $this->assertEquals(1, $task['is_active']);

        $exceptionCaught = false;
        try {
            $controller = new TaskStatusController($this->container);
            $controller->close();
        } catch (AccessForbiddenException $e) {
            $exceptionCaught = true;
        }

        $this->assertTrue($exceptionCaught, 'Expected AccessForbiddenException was not thrown');

        $task = $taskFinderModel->getById($taskId);
        $this->assertEquals(1, $task['is_active'], 'Task should remain open after failed close attempt');
    }

    public function testCloseTaskWithProjectMemberShouldBeAllowed()
    {
        list($userId, $projectId, $taskId) = $this->createTestUserAndProject();

        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);

        $this->assertTrue($projectUserRoleModel->addUser($projectId, $userId, Role::PROJECT_MEMBER));

        $user = $this->container['userModel']->getById($userId);
        $this->container['userSession']->initialize($user);

        $task = $taskFinderModel->getById($taskId);
        $this->assertEquals(1, $task['is_active']);

        $csrfToken = $this->container['token']->getCSRFToken();
        $this->setupRequest($taskId, $projectId, 'yes', $csrfToken);

        ob_start();
        try {
            $controller = new TaskStatusController($this->container);
            $controller->close();
        } catch (\Exception $e) {
        }
        ob_end_clean();

        $task = $taskFinderModel->getById($taskId);
        $this->assertEquals(0, $task['is_active'], 'Task should be closed after successful close operation');
    }

    public function testCloseTaskWithAdminShouldBeAllowed()
    {
        list(, $projectId, $taskId) = $this->createTestUserAndProject();

        $taskFinderModel = new TaskFinderModel($this->container);

        $admin = $this->container['userModel']->getById(1);
        $this->container['userSession']->initialize($admin);

        $task = $taskFinderModel->getById($taskId);
        $this->assertEquals(1, $task['is_active']);

        $csrfToken = $this->container['token']->getCSRFToken();
        $this->setupRequest($taskId, $projectId, 'yes', $csrfToken);

        ob_start();
        try {
            $controller = new TaskStatusController($this->container);
            $controller->close();
        } catch (\Exception $e) {
        }
        ob_end_clean();

        $task = $taskFinderModel->getById($taskId);
        $this->assertEquals(0, $task['is_active'], 'Task should be closed after successful close operation by admin');
    }

    public function testOpenTaskWithCustomRoleAndOpenCloseRestrictionShouldBeDenied()
    {
        list($userId, $projectId, $taskId) = $this->createTestUserAndProject();

        $projectRoleModel = new ProjectRoleModel($this->container);
        $projectRoleRestrictionModel = new ProjectRoleRestrictionModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);
        $taskStatusModel = $this->container['taskStatusModel'];

        $roleId = $projectRoleModel->create($projectId, 'Restricted Role');
        $this->assertEquals(1, $roleId);

        $this->assertTrue($projectUserRoleModel->addUser($projectId, $userId, 'Restricted Role'));

        $this->assertEquals(1, $projectRoleRestrictionModel->create(
            $projectId,
            $roleId,
            ProjectRoleRestrictionModel::RULE_TASK_OPEN_CLOSE
        ));

        $taskStatusModel->close($taskId);
        $task = $taskFinderModel->getById($taskId);
        $this->assertEquals(0, $task['is_active']);

        $user = $this->container['userModel']->getById($userId);
        $this->container['userSession']->initialize($user);

        $this->setupRequest($taskId, $projectId);

        $exceptionCaught = false;
        try {
            $controller = new TaskStatusController($this->container);
            $controller->open();
        } catch (AccessForbiddenException $e) {
            $exceptionCaught = true;
        }

        $this->assertTrue($exceptionCaught, 'Expected AccessForbiddenException was not thrown');

        $task = $taskFinderModel->getById($taskId);
        $this->assertEquals(0, $task['is_active'], 'Task should remain closed after failed open attempt');
    }

    public function testOpenTaskWithProjectMemberShouldBeAllowed()
    {
        list($userId, $projectId, $taskId) = $this->createTestUserAndProject();

        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);
        $taskStatusModel = $this->container['taskStatusModel'];

        $this->assertTrue($projectUserRoleModel->addUser($projectId, $userId, Role::PROJECT_MEMBER));

        $taskStatusModel->close($taskId);
        $task = $taskFinderModel->getById($taskId);
        $this->assertEquals(0, $task['is_active']);

        $user = $this->container['userModel']->getById($userId);
        $this->container['userSession']->initialize($user);

        $csrfToken = $this->container['token']->getCSRFToken();
        $this->setupRequest($taskId, $projectId, 'yes', $csrfToken);

        ob_start();
        try {
            $controller = new TaskStatusController($this->container);
            $controller->open();
        } catch (\Exception $e) {
        }
        ob_end_clean();

        $task = $taskFinderModel->getById($taskId);
        $this->assertEquals(1, $task['is_active'], 'Task should be open after successful open operation');
    }

    public function testOpenTaskWithAdminShouldBeAllowed()
    {
        list(, $projectId, $taskId) = $this->createTestUserAndProject();

        $taskFinderModel = new TaskFinderModel($this->container);
        $taskStatusModel = $this->container['taskStatusModel'];

        $taskStatusModel->close($taskId);
        $task = $taskFinderModel->getById($taskId);
        $this->assertEquals(0, $task['is_active']);

        $admin = $this->container['userModel']->getById(1);
        $this->container['userSession']->initialize($admin);

        $csrfToken = $this->container['token']->getCSRFToken();
        $this->setupRequest($taskId, $projectId, 'yes', $csrfToken);

        ob_start();
        try {
            $controller = new TaskStatusController($this->container);
            $controller->open();
        } catch (\Exception $e) {
        }
        ob_end_clean();

        $task = $taskFinderModel->getById($taskId);
        $this->assertEquals(1, $task['is_active'], 'Task should be open after successful open operation by admin');
    }
}
