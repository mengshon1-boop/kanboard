<?php

namespace KanboardTests\units\Core\Security;

use KanboardTests\units\Base;
use Kanboard\Core\Security\Role;
use Kanboard\ServiceProvider\AuthenticationProvider;

class ProjectViewerAccessMapTest extends Base
{
    protected $projectAccessMap;
    protected $apiProjectAccessMap;

    protected function setUp(): void
    {
        parent::setUp();
        
        $authProvider = new AuthenticationProvider();
        $this->projectAccessMap = $authProvider->getProjectAccessMap();
        $this->apiProjectAccessMap = $authProvider->getApiProjectAccessMap();
    }

    public function testCommentControllerRequiresProjectMember()
    {
        $this->assertControllerActionRequiresRole(
            'CommentController',
            'create',
            Role::PROJECT_MEMBER,
            'Web: Comment create'
        );
        $this->assertControllerActionRequiresRole(
            'CommentController',
            'save',
            Role::PROJECT_MEMBER,
            'Web: Comment save'
        );
        $this->assertControllerActionRequiresRole(
            'CommentController',
            'edit',
            Role::PROJECT_MEMBER,
            'Web: Comment edit'
        );
        $this->assertControllerActionRequiresRole(
            'CommentController',
            'update',
            Role::PROJECT_MEMBER,
            'Web: Comment update'
        );
        $this->assertControllerActionRequiresRole(
            'CommentController',
            'confirm',
            Role::PROJECT_MEMBER,
            'Web: Comment confirm'
        );
        $this->assertControllerActionRequiresRole(
            'CommentController',
            'remove',
            Role::PROJECT_MEMBER,
            'Web: Comment remove'
        );
    }

    public function testTaskFileControllerRequiresProjectMember()
    {
        $this->assertControllerActionRequiresRole(
            'TaskFileController',
            'screenshot',
            Role::PROJECT_MEMBER,
            'Web: TaskFile screenshot'
        );
        $this->assertControllerActionRequiresRole(
            'TaskFileController',
            'create',
            Role::PROJECT_MEMBER,
            'Web: TaskFile create'
        );
        $this->assertControllerActionRequiresRole(
            'TaskFileController',
            'save',
            Role::PROJECT_MEMBER,
            'Web: TaskFile save'
        );
        $this->assertControllerActionRequiresRole(
            'TaskFileController',
            'remove',
            Role::PROJECT_MEMBER,
            'Web: TaskFile remove'
        );
        $this->assertControllerActionRequiresRole(
            'TaskFileController',
            'confirm',
            Role::PROJECT_MEMBER,
            'Web: TaskFile confirm'
        );
    }

    public function testSubtaskControllerRequiresProjectMember()
    {
        $this->assertControllerActionRequiresRole(
            'SubtaskController',
            'create',
            Role::PROJECT_MEMBER,
            'Web: Subtask create'
        );
        $this->assertControllerActionRequiresRole(
            'SubtaskController',
            'save',
            Role::PROJECT_MEMBER,
            'Web: Subtask save'
        );
        $this->assertControllerActionRequiresRole(
            'SubtaskController',
            'edit',
            Role::PROJECT_MEMBER,
            'Web: Subtask edit'
        );
        $this->assertControllerActionRequiresRole(
            'SubtaskController',
            'update',
            Role::PROJECT_MEMBER,
            'Web: Subtask update'
        );
        $this->assertControllerActionRequiresRole(
            'SubtaskController',
            'confirm',
            Role::PROJECT_MEMBER,
            'Web: Subtask confirm'
        );
        $this->assertControllerActionRequiresRole(
            'SubtaskController',
            'remove',
            Role::PROJECT_MEMBER,
            'Web: Subtask remove'
        );
    }

    public function testTaskModificationControllerRequiresProjectMember()
    {
        $this->assertControllerActionRequiresRole(
            'TaskModificationController',
            'edit',
            Role::PROJECT_MEMBER,
            'Web: TaskModification edit'
        );
        $this->assertControllerActionRequiresRole(
            'TaskModificationController',
            'update',
            Role::PROJECT_MEMBER,
            'Web: TaskModification update'
        );
        $this->assertControllerActionRequiresRole(
            'TaskModificationController',
            'assignToMe',
            Role::PROJECT_MEMBER,
            'Web: TaskModification assignToMe'
        );
        $this->assertControllerActionRequiresRole(
            'TaskModificationController',
            'start',
            Role::PROJECT_MEMBER,
            'Web: TaskModification start'
        );
    }

    public function testApiCommentProcedureRequiresProjectMember()
    {
        $this->assertApiProcedureRequiresRole(
            'CommentProcedure',
            'createComment',
            Role::PROJECT_MEMBER,
            'API: createComment'
        );
        $this->assertApiProcedureRequiresRole(
            'CommentProcedure',
            'updateComment',
            Role::PROJECT_MEMBER,
            'API: updateComment'
        );
        $this->assertApiProcedureRequiresRole(
            'CommentProcedure',
            'removeComment',
            Role::PROJECT_MEMBER,
            'API: removeComment'
        );
    }

    public function testApiSubtaskProcedureRequiresProjectMember()
    {
        $this->assertApiProcedureRequiresRole(
            'SubtaskProcedure',
            'createSubtask',
            Role::PROJECT_MEMBER,
            'API: createSubtask'
        );
        $this->assertApiProcedureRequiresRole(
            'SubtaskProcedure',
            'updateSubtask',
            Role::PROJECT_MEMBER,
            'API: updateSubtask'
        );
        $this->assertApiProcedureRequiresRole(
            'SubtaskProcedure',
            'removeSubtask',
            Role::PROJECT_MEMBER,
            'API: removeSubtask'
        );
    }

    public function testApiTaskFileProcedureRequiresProjectMember()
    {
        $this->assertApiProcedureRequiresRole(
            'TaskFileProcedure',
            'createTaskFile',
            Role::PROJECT_MEMBER,
            'API: createTaskFile'
        );
        $this->assertApiProcedureRequiresRole(
            'TaskFileProcedure',
            'removeTaskFile',
            Role::PROJECT_MEMBER,
            'API: removeTaskFile'
        );
        $this->assertApiProcedureRequiresRole(
            'TaskFileProcedure',
            'removeAllTaskFiles',
            Role::PROJECT_MEMBER,
            'API: removeAllTaskFiles'
        );
    }

    public function testApiTaskProcedureRequiresProjectMember()
    {
        $this->assertApiProcedureRequiresRole(
            'TaskProcedure',
            'createTask',
            Role::PROJECT_MEMBER,
            'API: createTask'
        );
        $this->assertApiProcedureRequiresRole(
            'TaskProcedure',
            'updateTask',
            Role::PROJECT_MEMBER,
            'API: updateTask'
        );
        $this->assertApiProcedureRequiresRole(
            'TaskProcedure',
            'removeTask',
            Role::PROJECT_MEMBER,
            'API: removeTask'
        );
    }

    protected function assertControllerActionRequiresRole($controller, $action, $requiredRole, $description = '')
    {
        $roles = $this->projectAccessMap->getRoles($controller, $action);
        
        $this->assertContains(
            $requiredRole,
            $roles,
            sprintf(
                '%s: %s::%s should require role %s. Got roles: %s',
                $description,
                $controller,
                $action,
                $requiredRole,
                implode(', ', $roles)
            )
        );
        
        $this->assertNotContains(
            Role::PROJECT_VIEWER,
            $roles,
            sprintf(
                '%s: %s::%s should NOT be accessible by PROJECT_VIEWER',
                $description,
                $controller,
                $action
            )
        );
    }

    protected function assertApiProcedureRequiresRole($class, $method, $requiredRole, $description = '')
    {
        $roles = $this->apiProjectAccessMap->getRoles($class, $method);
        
        $this->assertContains(
            $requiredRole,
            $roles,
            sprintf(
                '%s: %s::%s should require role %s. Got roles: %s',
                $description,
                $class,
                $method,
                $requiredRole,
                implode(', ', $roles)
            )
        );
        
        $this->assertNotContains(
            Role::PROJECT_VIEWER,
            $roles,
            sprintf(
                '%s: %s::%s should NOT be accessible by PROJECT_VIEWER',
                $description,
                $class,
                $method
            )
        );
    }
}
