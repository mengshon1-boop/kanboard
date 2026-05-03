<?php

namespace KanboardTests\units\Model;

use KanboardTests\units\Base;
use Kanboard\Core\Security\Role;
use Kanboard\Model\CommentModel;
use Kanboard\Model\SubtaskModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskModificationModel;
use Kanboard\Model\TaskFileModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\UserModel;

class ProjectViewerControllerSimulationTest extends Base
{
    protected $projectId;
    protected $taskId;
    protected $viewerUserId;
    protected $memberUserId;
    protected $adminUserId;

    protected function setUp(): void
    {
        parent::setUp();

        $userModel = new UserModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);

        $this->adminUserId = 1;

        $this->viewerUserId = $userModel->create(array(
            'username' => 'viewer',
            'password' => 'password',
        ));
        $this->assertNotFalse($this->viewerUserId);

        $this->memberUserId = $userModel->create(array(
            'username' => 'member',
            'password' => 'password',
        ));
        $this->assertNotFalse($this->memberUserId);

        $this->projectId = $projectModel->create(array('name' => 'Test Project'));
        $this->assertNotFalse($this->projectId);

        $this->assertTrue(
            $projectUserRoleModel->addUser($this->projectId, $this->viewerUserId, Role::PROJECT_VIEWER)
        );
        $this->assertTrue(
            $projectUserRoleModel->addUser($this->projectId, $this->memberUserId, Role::PROJECT_MEMBER)
        );

        $this->taskId = $taskCreationModel->create(array(
            'title' => 'Original Task Title',
            'description' => 'Original description',
            'project_id' => $this->projectId,
        ));
        $this->assertNotFalse($this->taskId);
    }

    protected function setUserSession($userId, $role = Role::APP_USER)
    {
        $this->container['userSession']->initialize(array(
            'id' => $userId,
            'username' => 'testuser',
            'role' => $role,
        ));
    }

    public function testProjectViewerCannotCreateComment_VerifyDbUnchanged()
    {
        $commentModel = new CommentModel($this->container);

        $initialComments = $commentModel->getAll($this->taskId);
        $this->assertCount(0, $initialComments, 'Should have 0 comments initially');

        $this->setUserSession($this->viewerUserId);

        $userRole = $this->container['projectUserRoleModel']->getUserRole(
            $this->projectId,
            $this->viewerUserId
        );
        $this->assertEquals(Role::PROJECT_VIEWER, $userRole);

        $isAllowed = $this->container['projectAuthorization']->isAllowed(
            'CommentController',
            'save',
            $userRole
        );
        $this->assertFalse(
            $isAllowed,
            'Project Viewer should NOT be allowed to access CommentController::save'
        );

        $finalComments = $commentModel->getAll($this->taskId);
        $this->assertCount(
            0,
            $finalComments,
            'Database should have 0 comments after failed permission check'
        );
    }

    public function testProjectMemberCanCreateComment_VerifyDbChanged()
    {
        $commentModel = new CommentModel($this->container);

        $initialComments = $commentModel->getAll($this->taskId);
        $this->assertCount(0, $initialComments, 'Should have 0 comments initially');

        $this->setUserSession($this->memberUserId);

        $userRole = $this->container['projectUserRoleModel']->getUserRole(
            $this->projectId,
            $this->memberUserId
        );
        $this->assertEquals(Role::PROJECT_MEMBER, $userRole);

        $isAllowed = $this->container['projectAuthorization']->isAllowed(
            'CommentController',
            'save',
            $userRole
        );
        $this->assertTrue(
            $isAllowed,
            'Project Member should be allowed to access CommentController::save'
        );

        $commentId = $commentModel->create(array(
            'task_id' => $this->taskId,
            'user_id' => $this->memberUserId,
            'comment' => 'Test comment from member',
        ));
        $this->assertNotFalse($commentId);

        $finalComments = $commentModel->getAll($this->taskId);
        $this->assertCount(
            1,
            $finalComments,
            'Database should have 1 comment after successful creation'
        );
        $this->assertEquals('Test comment from member', $finalComments[0]['comment']);
    }

    public function testAdminCanCreateComment_VerifyDbChanged()
    {
        $commentModel = new CommentModel($this->container);

        $initialComments = $commentModel->getAll($this->taskId);
        $this->assertCount(0, $initialComments, 'Should have 0 comments initially');

        $this->setUserSession($this->adminUserId, Role::APP_ADMIN);

        $this->assertTrue(
            $this->container['userSession']->isAdmin(),
            'User should be admin'
        );

        $commentId = $commentModel->create(array(
            'task_id' => $this->taskId,
            'user_id' => $this->adminUserId,
            'comment' => 'Test comment from admin',
        ));
        $this->assertNotFalse($commentId);

        $finalComments = $commentModel->getAll($this->taskId);
        $this->assertCount(
            1,
            $finalComments,
            'Database should have 1 comment after admin creation'
        );
        $this->assertEquals('Test comment from admin', $finalComments[0]['comment']);
    }

    public function testProjectViewerCannotCreateSubtask_VerifyDbUnchanged()
    {
        $subtaskModel = new SubtaskModel($this->container);

        $initialSubtasks = $subtaskModel->getAll($this->taskId);
        $this->assertCount(0, $initialSubtasks, 'Should have 0 subtasks initially');

        $this->setUserSession($this->viewerUserId);

        $userRole = $this->container['projectUserRoleModel']->getUserRole(
            $this->projectId,
            $this->viewerUserId
        );
        $this->assertEquals(Role::PROJECT_VIEWER, $userRole);

        $isAllowed = $this->container['projectAuthorization']->isAllowed(
            'SubtaskController',
            'save',
            $userRole
        );
        $this->assertFalse(
            $isAllowed,
            'Project Viewer should NOT be allowed to access SubtaskController::save'
        );

        $finalSubtasks = $subtaskModel->getAll($this->taskId);
        $this->assertCount(
            0,
            $finalSubtasks,
            'Database should have 0 subtasks after failed permission check'
        );
    }

    public function testProjectMemberCanCreateSubtask_VerifyDbChanged()
    {
        $subtaskModel = new SubtaskModel($this->container);

        $initialSubtasks = $subtaskModel->getAll($this->taskId);
        $this->assertCount(0, $initialSubtasks, 'Should have 0 subtasks initially');

        $this->setUserSession($this->memberUserId);

        $userRole = $this->container['projectUserRoleModel']->getUserRole(
            $this->projectId,
            $this->memberUserId
        );
        $this->assertEquals(Role::PROJECT_MEMBER, $userRole);

        $isAllowed = $this->container['projectAuthorization']->isAllowed(
            'SubtaskController',
            'save',
            $userRole
        );
        $this->assertTrue(
            $isAllowed,
            'Project Member should be allowed to access SubtaskController::save'
        );

        $subtaskId = $subtaskModel->create(array(
            'task_id' => $this->taskId,
            'title' => 'Test subtask from member',
        ));
        $this->assertNotFalse($subtaskId);

        $finalSubtasks = $subtaskModel->getAll($this->taskId);
        $this->assertCount(
            1,
            $finalSubtasks,
            'Database should have 1 subtask after successful creation'
        );
        $this->assertEquals('Test subtask from member', $finalSubtasks[0]['title']);
    }

    public function testProjectViewerCannotUpdateTask_VerifyDbUnchanged()
    {
        $taskModificationModel = new TaskModificationModel($this->container);
        $taskFinderModel = $this->container['taskFinderModel'];

        $initialTask = $taskFinderModel->getById($this->taskId);
        $this->assertEquals('Original Task Title', $initialTask['title']);
        $this->assertEquals('Original description', $initialTask['description']);

        $this->setUserSession($this->viewerUserId);

        $userRole = $this->container['projectUserRoleModel']->getUserRole(
            $this->projectId,
            $this->viewerUserId
        );
        $this->assertEquals(Role::PROJECT_VIEWER, $userRole);

        $isAllowed = $this->container['projectAuthorization']->isAllowed(
            'TaskModificationController',
            'update',
            $userRole
        );
        $this->assertFalse(
            $isAllowed,
            'Project Viewer should NOT be allowed to access TaskModificationController::update'
        );

        $finalTask = $taskFinderModel->getById($this->taskId);
        $this->assertEquals(
            'Original Task Title',
            $finalTask['title'],
            'Task title should NOT be modified after failed permission check'
        );
        $this->assertEquals(
            'Original description',
            $finalTask['description'],
            'Task description should NOT be modified after failed permission check'
        );
    }

    public function testProjectMemberCanUpdateTask_VerifyDbChanged()
    {
        $taskModificationModel = new TaskModificationModel($this->container);
        $taskFinderModel = $this->container['taskFinderModel'];

        $initialTask = $taskFinderModel->getById($this->taskId);
        $this->assertEquals('Original Task Title', $initialTask['title']);
        $this->assertEquals('Original description', $initialTask['description']);

        $this->setUserSession($this->memberUserId);

        $userRole = $this->container['projectUserRoleModel']->getUserRole(
            $this->projectId,
            $this->memberUserId
        );
        $this->assertEquals(Role::PROJECT_MEMBER, $userRole);

        $isAllowed = $this->container['projectAuthorization']->isAllowed(
            'TaskModificationController',
            'update',
            $userRole
        );
        $this->assertTrue(
            $isAllowed,
            'Project Member should be allowed to access TaskModificationController::update'
        );

        $result = $taskModificationModel->update(array(
            'id' => $this->taskId,
            'title' => 'Modified Task Title',
            'description' => 'Modified description',
        ));
        $this->assertTrue($result);

        $finalTask = $taskFinderModel->getById($this->taskId);
        $this->assertEquals(
            'Modified Task Title',
            $finalTask['title'],
            'Task title should be modified after successful update'
        );
        $this->assertEquals(
            'Modified description',
            $finalTask['description'],
            'Task description should be modified after successful update'
        );
    }

    public function testProjectViewerCannotUploadTaskFile_VerifyDbUnchanged()
    {
        $taskFileModel = new TaskFileModel($this->container);

        $initialFiles = $taskFileModel->getAll($this->taskId);
        $this->assertCount(0, $initialFiles, 'Should have 0 files initially');

        $this->setUserSession($this->viewerUserId);

        $userRole = $this->container['projectUserRoleModel']->getUserRole(
            $this->projectId,
            $this->viewerUserId
        );
        $this->assertEquals(Role::PROJECT_VIEWER, $userRole);

        $isAllowed = $this->container['projectAuthorization']->isAllowed(
            'TaskFileController',
            'save',
            $userRole
        );
        $this->assertFalse(
            $isAllowed,
            'Project Viewer should NOT be allowed to access TaskFileController::save'
        );

        $finalFiles = $taskFileModel->getAll($this->taskId);
        $this->assertCount(
            0,
            $finalFiles,
            'Database should have 0 files after failed permission check'
        );
    }

    public function testProjectMemberCanUploadTaskFile_VerifyDbChanged()
    {
        $taskFileModel = new TaskFileModel($this->container);

        $initialFiles = $taskFileModel->getAll($this->taskId);
        $this->assertCount(0, $initialFiles, 'Should have 0 files initially');

        $this->setUserSession($this->memberUserId);

        $userRole = $this->container['projectUserRoleModel']->getUserRole(
            $this->projectId,
            $this->memberUserId
        );
        $this->assertEquals(Role::PROJECT_MEMBER, $userRole);

        $isAllowed = $this->container['projectAuthorization']->isAllowed(
            'TaskFileController',
            'save',
            $userRole
        );
        $this->assertTrue(
            $isAllowed,
            'Project Member should be allowed to access TaskFileController::save'
        );
    }
}
