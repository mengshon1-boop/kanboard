<?php

namespace KanboardTests\units\Controller;

use KanboardTests\units\Base;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Security\Role;
use Kanboard\Controller\CommentController;
use Kanboard\Controller\SubtaskController;
use Kanboard\Controller\TaskModificationController;
use Kanboard\Controller\TaskFileController;
use Kanboard\Middleware\ProjectAuthorizationMiddleware;

class ProjectViewerControllerTest extends Base
{
    protected $projectId;
    protected $taskId;
    protected $viewerUserId;
    protected $memberUserId;
    protected $adminUserId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUserId = 1;

        $this->viewerUserId = $this->container['userModel']->create(array(
            'username' => 'viewer_user',
            'password' => 'password123',
        ));
        $this->assertNotFalse($this->viewerUserId, 'Failed to create viewer user');

        $this->memberUserId = $this->container['userModel']->create(array(
            'username' => 'member_user',
            'password' => 'password123',
        ));
        $this->assertNotFalse($this->memberUserId, 'Failed to create member user');

        $this->projectId = $this->container['projectModel']->create(array(
            'name' => 'Test Project for Controller Access',
        ));
        $this->assertNotFalse($this->projectId, 'Failed to create project');

        $this->assertTrue(
            $this->container['projectUserRoleModel']->addUser($this->projectId, $this->viewerUserId, Role::PROJECT_VIEWER),
            'Failed to add viewer to project'
        );

        $this->assertTrue(
            $this->container['projectUserRoleModel']->addUser($this->projectId, $this->memberUserId, Role::PROJECT_MEMBER),
            'Failed to add member to project'
        );

        $this->taskId = $this->container['taskCreationModel']->create(array(
            'title' => 'Original Task Title',
            'description' => 'Original task description',
            'project_id' => $this->projectId,
        ));
        $this->assertNotFalse($this->taskId, 'Failed to create task');
    }

    protected function setUserSession($userId, $role = Role::APP_USER)
    {
        $this->container['userSession']->initialize(array(
            'id' => $userId,
            'username' => 'testuser_' . $userId,
            'role' => $role,
        ));
    }

    protected function setupRequestWithTask($taskId, array $postData = array(), array $filesData = array())
    {
        $csrfToken = $this->container['token']->getCSRFToken();
        $postData['csrf_token'] = $csrfToken;

        $server = array(
            'REQUEST_METHOD' => 'POST',
            'REQUEST_URI' => '/task/' . $taskId . '/comment/save',
        );

        $get = array(
            'task_id' => $taskId,
        );

        $this->container['request'] = new Request(
            $this->container,
            $server,
            $get,
            $postData,
            $filesData,
            array()
        );
    }

    protected function runProjectAuthorizationMiddleware()
    {
        $middleware = new ProjectAuthorizationMiddleware($this->container);
        $middleware->execute();
    }

    public function testProjectViewerCannotSaveComment_VerifyDbUnchanged()
    {
        $initialComments = $this->container['commentModel']->getAll($this->taskId);
        $this->assertCount(0, $initialComments, 'Should have 0 comments initially');

        $this->setUserSession($this->viewerUserId);
        $this->setupRequestWithTask($this->taskId, array(
            'comment' => 'Comment from Project Viewer',
        ));

        $exceptionCaught = false;
        try {
            $this->runProjectAuthorizationMiddleware();
            $controller = new CommentController($this->container);
            $controller->save();
        } catch (AccessForbiddenException $e) {
            $exceptionCaught = true;
        }

        $this->assertTrue($exceptionCaught, 'Expected AccessForbiddenException was not thrown for Project Viewer');

        $finalComments = $this->container['commentModel']->getAll($this->taskId);
        $this->assertCount(0, $finalComments, 'Database should have 0 comments - comment was created despite access denial');
    }

    public function testProjectMemberCanSaveComment_VerifyDbChanged()
    {
        $initialComments = $this->container['commentModel']->getAll($this->taskId);
        $this->assertCount(0, $initialComments, 'Should have 0 comments initially');

        $this->setUserSession($this->memberUserId);
        $this->setupRequestWithTask($this->taskId, array(
            'comment' => 'Comment from Project Member',
        ));

        $exceptionCaught = false;
        try {
            $this->runProjectAuthorizationMiddleware();
            $controller = new CommentController($this->container);
            $controller->save();
        } catch (AccessForbiddenException $e) {
            $exceptionCaught = true;
        }

        $this->assertFalse($exceptionCaught, 'Project Member should have access to save comment');

        $finalComments = $this->container['commentModel']->getAll($this->taskId);
        $this->assertCount(1, $finalComments, 'Database should have 1 comment after successful save');
        $this->assertEquals('Comment from Project Member', $finalComments[0]['comment']);
    }

    public function testAdminCanSaveComment_VerifyDbChanged()
    {
        $initialComments = $this->container['commentModel']->getAll($this->taskId);
        $this->assertCount(0, $initialComments, 'Should have 0 comments initially');

        $this->setUserSession($this->adminUserId, Role::APP_ADMIN);
        $this->setupRequestWithTask($this->taskId, array(
            'comment' => 'Comment from Admin',
        ));

        $exceptionCaught = false;
        try {
            $this->runProjectAuthorizationMiddleware();
            $controller = new CommentController($this->container);
            $controller->save();
        } catch (AccessForbiddenException $e) {
            $exceptionCaught = true;
        }

        $this->assertFalse($exceptionCaught, 'Admin should have access to save comment');

        $finalComments = $this->container['commentModel']->getAll($this->taskId);
        $this->assertCount(1, $finalComments, 'Database should have 1 comment after admin save');
        $this->assertEquals('Comment from Admin', $finalComments[0]['comment']);
    }

    public function testProjectViewerCannotSaveSubtask_VerifyDbUnchanged()
    {
        $initialSubtasks = $this->container['subtaskModel']->getAll($this->taskId);
        $this->assertCount(0, $initialSubtasks, 'Should have 0 subtasks initially');

        $this->setUserSession($this->viewerUserId);
        $this->setupRequestWithTask($this->taskId, array(
            'title' => 'Subtask from Project Viewer',
            'time_estimated' => 2,
        ));

        $exceptionCaught = false;
        try {
            $this->runProjectAuthorizationMiddleware();
            $controller = new SubtaskController($this->container);
            $controller->save();
        } catch (AccessForbiddenException $e) {
            $exceptionCaught = true;
        }

        $this->assertTrue($exceptionCaught, 'Expected AccessForbiddenException was not thrown for Project Viewer');

        $finalSubtasks = $this->container['subtaskModel']->getAll($this->taskId);
        $this->assertCount(0, $finalSubtasks, 'Database should have 0 subtasks - subtask was created despite access denial');
    }

    public function testProjectMemberCanSaveSubtask_VerifyDbChanged()
    {
        $initialSubtasks = $this->container['subtaskModel']->getAll($this->taskId);
        $this->assertCount(0, $initialSubtasks, 'Should have 0 subtasks initially');

        $this->setUserSession($this->memberUserId);
        $this->setupRequestWithTask($this->taskId, array(
            'title' => 'Subtask from Project Member',
            'time_estimated' => 2,
        ));

        $exceptionCaught = false;
        try {
            $this->runProjectAuthorizationMiddleware();
            $controller = new SubtaskController($this->container);
            $controller->save();
        } catch (AccessForbiddenException $e) {
            $exceptionCaught = true;
        }

        $this->assertFalse($exceptionCaught, 'Project Member should have access to save subtask');

        $finalSubtasks = $this->container['subtaskModel']->getAll($this->taskId);
        $this->assertCount(1, $finalSubtasks, 'Database should have 1 subtask after successful save');
        $this->assertEquals('Subtask from Project Member', $finalSubtasks[0]['title']);
    }

    public function testAdminCanSaveSubtask_VerifyDbChanged()
    {
        $initialSubtasks = $this->container['subtaskModel']->getAll($this->taskId);
        $this->assertCount(0, $initialSubtasks, 'Should have 0 subtasks initially');

        $this->setUserSession($this->adminUserId, Role::APP_ADMIN);
        $this->setupRequestWithTask($this->taskId, array(
            'title' => 'Subtask from Admin',
            'time_estimated' => 2,
        ));

        $exceptionCaught = false;
        try {
            $this->runProjectAuthorizationMiddleware();
            $controller = new SubtaskController($this->container);
            $controller->save();
        } catch (AccessForbiddenException $e) {
            $exceptionCaught = true;
        }

        $this->assertFalse($exceptionCaught, 'Admin should have access to save subtask');

        $finalSubtasks = $this->container['subtaskModel']->getAll($this->taskId);
        $this->assertCount(1, $finalSubtasks, 'Database should have 1 subtask after admin save');
        $this->assertEquals('Subtask from Admin', $finalSubtasks[0]['title']);
    }

    public function testProjectViewerCannotUpdateTask_VerifyDbUnchanged()
    {
        $initialTask = $this->container['taskFinderModel']->getById($this->taskId);
        $this->assertEquals('Original Task Title', $initialTask['title']);
        $this->assertEquals('Original task description', $initialTask['description']);

        $this->setUserSession($this->viewerUserId);
        $this->setupRequestWithTask($this->taskId, array(
            'id' => $this->taskId,
            'title' => 'Modified Title by Viewer',
            'description' => 'Modified description by Viewer',
            'project_id' => $this->projectId,
            'color_id' => 'yellow',
            'column_id' => 1,
        ));

        $exceptionCaught = false;
        try {
            $this->runProjectAuthorizationMiddleware();
            $controller = new TaskModificationController($this->container);
            $controller->update();
        } catch (AccessForbiddenException $e) {
            $exceptionCaught = true;
        }

        $this->assertTrue($exceptionCaught, 'Expected AccessForbiddenException was not thrown for Project Viewer');

        $finalTask = $this->container['taskFinderModel']->getById($this->taskId);
        $this->assertEquals('Original Task Title', $finalTask['title'], 'Task title was modified despite access denial');
        $this->assertEquals('Original task description', $finalTask['description'], 'Task description was modified despite access denial');
    }

    public function testProjectMemberCanUpdateTask_VerifyDbChanged()
    {
        $initialTask = $this->container['taskFinderModel']->getById($this->taskId);
        $this->assertEquals('Original Task Title', $initialTask['title']);
        $this->assertEquals('Original task description', $initialTask['description']);

        $this->setUserSession($this->memberUserId);
        $this->setupRequestWithTask($this->taskId, array(
            'id' => $this->taskId,
            'title' => 'Modified Title by Member',
            'description' => 'Modified description by Member',
            'project_id' => $this->projectId,
            'color_id' => 'yellow',
            'column_id' => 1,
        ));

        $exceptionCaught = false;
        try {
            $this->runProjectAuthorizationMiddleware();
            $controller = new TaskModificationController($this->container);
            $controller->update();
        } catch (AccessForbiddenException $e) {
            $exceptionCaught = true;
        }

        $this->assertFalse($exceptionCaught, 'Project Member should have access to update task');

        $finalTask = $this->container['taskFinderModel']->getById($this->taskId);
        $this->assertEquals('Modified Title by Member', $finalTask['title'], 'Task title was not updated');
        $this->assertEquals('Modified description by Member', $finalTask['description'], 'Task description was not updated');
    }

    public function testAdminCanUpdateTask_VerifyDbChanged()
    {
        $initialTask = $this->container['taskFinderModel']->getById($this->taskId);
        $this->assertEquals('Original Task Title', $initialTask['title']);
        $this->assertEquals('Original task description', $initialTask['description']);

        $this->setUserSession($this->adminUserId, Role::APP_ADMIN);
        $this->setupRequestWithTask($this->taskId, array(
            'id' => $this->taskId,
            'title' => 'Modified Title by Admin',
            'description' => 'Modified description by Admin',
            'project_id' => $this->projectId,
            'color_id' => 'yellow',
            'column_id' => 1,
        ));

        $exceptionCaught = false;
        try {
            $this->runProjectAuthorizationMiddleware();
            $controller = new TaskModificationController($this->container);
            $controller->update();
        } catch (AccessForbiddenException $e) {
            $exceptionCaught = true;
        }

        $this->assertFalse($exceptionCaught, 'Admin should have access to update task');

        $finalTask = $this->container['taskFinderModel']->getById($this->taskId);
        $this->assertEquals('Modified Title by Admin', $finalTask['title'], 'Task title was not updated by admin');
        $this->assertEquals('Modified description by Admin', $finalTask['description'], 'Task description was not updated by admin');
    }

    public function testProjectViewerCannotSaveTaskFile_VerifyDbUnchanged()
    {
        $initialFiles = $this->container['taskFileModel']->getAll($this->taskId);
        $this->assertCount(0, $initialFiles, 'Should have 0 files initially');

        $this->setUserSession($this->viewerUserId);
        $this->setupRequestWithTask($this->taskId, array(), array());

        $exceptionCaught = false;
        try {
            $this->runProjectAuthorizationMiddleware();
            $controller = new TaskFileController($this->container);
            $controller->save();
        } catch (AccessForbiddenException $e) {
            $exceptionCaught = true;
        }

        $this->assertTrue($exceptionCaught, 'Expected AccessForbiddenException was not thrown for Project Viewer');

        $finalFiles = $this->container['taskFileModel']->getAll($this->taskId);
        $this->assertCount(0, $finalFiles, 'Database should have 0 files - file was uploaded despite access denial');
    }

    public function testProjectMemberCanAccessTaskFileSave_VerifyPermission()
    {
        $this->setUserSession($this->memberUserId);
        $this->setupRequestWithTask($this->taskId, array(), array());

        $exceptionCaught = false;
        try {
            $this->runProjectAuthorizationMiddleware();
        } catch (AccessForbiddenException $e) {
            $exceptionCaught = true;
        }

        $this->assertFalse($exceptionCaught, 'Project Member should have access to TaskFileController::save');
    }

    public function testAdminCanAccessTaskFileSave_VerifyPermission()
    {
        $this->setUserSession($this->adminUserId, Role::APP_ADMIN);
        $this->setupRequestWithTask($this->taskId, array(), array());

        $exceptionCaught = false;
        try {
            $this->runProjectAuthorizationMiddleware();
        } catch (AccessForbiddenException $e) {
            $exceptionCaught = true;
        }

        $this->assertFalse($exceptionCaught, 'Admin should have access to TaskFileController::save');
    }
}
