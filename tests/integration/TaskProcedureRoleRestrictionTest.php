<?php

namespace KanboardTests\integration;

use Kanboard\Model\ProjectRoleModel;
use Kanboard\Model\ProjectRoleRestrictionModel;

class TaskProcedureRoleRestrictionTest extends BaseProcedureTest
{
    protected $projectName = 'Role Restriction Project';

    public function testMoveTaskPositionWithCustomRoleAndMoveRestrictionShouldBeDenied()
    {
        $this->assertCreateTeamProject();

        $roleName = 'Restricted Role';
        $roleId = $this->admin->createProjectRole($this->projectId, $roleName);
        $this->assertNotFalse($roleId);

        $this->assertTrue($this->admin->addProjectRoleRestriction(
            $this->projectId,
            $roleName,
            ProjectRoleRestrictionModel::RULE_TASK_MOVE
        ));

        $this->assertTrue($this->admin->addProjectUser($this->projectId, $this->userUserId, $roleName));

        $taskId = $this->admin->createTask('Test Task', $this->projectId);
        $this->assertNotFalse($taskId);

        $task = $this->admin->getTask($taskId);
        $this->assertEquals(1, $task['column_id']);
        $originalColumnId = $task['column_id'];

        $exceptionCaught = false;
        try {
            $this->user->moveTaskPosition($this->projectId, $taskId, 2, 1, 0);
        } catch (\JsonRPC\Exception\AccessDeniedException $e) {
            $exceptionCaught = true;
        }

        $this->assertTrue($exceptionCaught, 'Expected AccessDeniedException was not thrown');

        $task = $this->admin->getTask($taskId);
        $this->assertEquals($originalColumnId, $task['column_id'], 'Task should remain in original column after failed moveTaskPosition');
    }

    public function testMoveTaskPositionWithProjectMemberShouldBeAllowed()
    {
        $this->assertCreateTeamProject();
        $this->assertTrue($this->admin->addProjectUser($this->projectId, $this->userUserId, 'project-member'));

        $taskId = $this->admin->createTask('Test Task', $this->projectId);
        $this->assertNotFalse($taskId);

        $task = $this->admin->getTask($taskId);
        $this->assertEquals(1, $task['column_id']);

        $result = $this->user->moveTaskPosition($this->projectId, $taskId, 2, 1, 0);
        $this->assertTrue($result);

        $task = $this->admin->getTask($taskId);
        $this->assertEquals(2, $task['column_id'], 'Task should be moved to column 2');
    }

    public function testMoveTaskPositionWithAdminShouldBeAllowed()
    {
        $this->assertCreateTeamProject();

        $taskId = $this->admin->createTask('Test Task', $this->projectId);
        $this->assertNotFalse($taskId);

        $task = $this->admin->getTask($taskId);
        $this->assertEquals(1, $task['column_id']);

        $result = $this->admin->moveTaskPosition($this->projectId, $taskId, 2, 1, 0);
        $this->assertTrue($result);

        $task = $this->admin->getTask($taskId);
        $this->assertEquals(2, $task['column_id'], 'Task should be moved to column 2 by admin');
    }

    public function testCloseTaskWithCustomRoleAndOpenCloseRestrictionShouldBeDenied()
    {
        $this->assertCreateTeamProject();

        $roleName = 'Restricted Role';
        $roleId = $this->admin->createProjectRole($this->projectId, $roleName);
        $this->assertNotFalse($roleId);

        $this->assertTrue($this->admin->addProjectRoleRestriction(
            $this->projectId,
            $roleName,
            ProjectRoleRestrictionModel::RULE_TASK_OPEN_CLOSE
        ));

        $this->assertTrue($this->admin->addProjectUser($this->projectId, $this->userUserId, $roleName));

        $taskId = $this->admin->createTask('Test Task', $this->projectId);
        $this->assertNotFalse($taskId);

        $task = $this->admin->getTask($taskId);
        $this->assertEquals(1, $task['is_active']);
        $originalStatus = $task['is_active'];

        $exceptionCaught = false;
        try {
            $this->user->closeTask($taskId);
        } catch (\JsonRPC\Exception\AccessDeniedException $e) {
            $exceptionCaught = true;
        }

        $this->assertTrue($exceptionCaught, 'Expected AccessDeniedException was not thrown');

        $task = $this->admin->getTask($taskId);
        $this->assertEquals($originalStatus, $task['is_active'], 'Task should remain open after failed closeTask');
    }

    public function testCloseTaskWithProjectMemberShouldBeAllowed()
    {
        $this->assertCreateTeamProject();
        $this->assertTrue($this->admin->addProjectUser($this->projectId, $this->userUserId, 'project-member'));

        $taskId = $this->admin->createTask('Test Task', $this->projectId);
        $this->assertNotFalse($taskId);

        $task = $this->admin->getTask($taskId);
        $this->assertEquals(1, $task['is_active']);

        $result = $this->user->closeTask($taskId);
        $this->assertTrue($result);

        $task = $this->admin->getTask($taskId);
        $this->assertEquals(0, $task['is_active'], 'Task should be closed');
    }

    public function testCloseTaskWithAdminShouldBeAllowed()
    {
        $this->assertCreateTeamProject();

        $taskId = $this->admin->createTask('Test Task', $this->projectId);
        $this->assertNotFalse($taskId);

        $task = $this->admin->getTask($taskId);
        $this->assertEquals(1, $task['is_active']);

        $result = $this->admin->closeTask($taskId);
        $this->assertTrue($result);

        $task = $this->admin->getTask($taskId);
        $this->assertEquals(0, $task['is_active'], 'Task should be closed by admin');
    }

    public function testOpenTaskWithCustomRoleAndOpenCloseRestrictionShouldBeDenied()
    {
        $this->assertCreateTeamProject();

        $roleName = 'Restricted Role';
        $roleId = $this->admin->createProjectRole($this->projectId, $roleName);
        $this->assertNotFalse($roleId);

        $this->assertTrue($this->admin->addProjectRoleRestriction(
            $this->projectId,
            $roleName,
            ProjectRoleRestrictionModel::RULE_TASK_OPEN_CLOSE
        ));

        $this->assertTrue($this->admin->addProjectUser($this->projectId, $this->userUserId, $roleName));

        $taskId = $this->admin->createTask('Test Task', $this->projectId);
        $this->assertNotFalse($taskId);

        $this->admin->closeTask($taskId);
        $task = $this->admin->getTask($taskId);
        $this->assertEquals(0, $task['is_active']);
        $originalStatus = $task['is_active'];

        $exceptionCaught = false;
        try {
            $this->user->openTask($taskId);
        } catch (\JsonRPC\Exception\AccessDeniedException $e) {
            $exceptionCaught = true;
        }

        $this->assertTrue($exceptionCaught, 'Expected AccessDeniedException was not thrown');

        $task = $this->admin->getTask($taskId);
        $this->assertEquals($originalStatus, $task['is_active'], 'Task should remain closed after failed openTask');
    }

    public function testOpenTaskWithProjectMemberShouldBeAllowed()
    {
        $this->assertCreateTeamProject();
        $this->assertTrue($this->admin->addProjectUser($this->projectId, $this->userUserId, 'project-member'));

        $taskId = $this->admin->createTask('Test Task', $this->projectId);
        $this->assertNotFalse($taskId);

        $this->admin->closeTask($taskId);
        $task = $this->admin->getTask($taskId);
        $this->assertEquals(0, $task['is_active']);

        $result = $this->user->openTask($taskId);
        $this->assertTrue($result);

        $task = $this->admin->getTask($taskId);
        $this->assertEquals(1, $task['is_active'], 'Task should be open');
    }

    public function testOpenTaskWithAdminShouldBeAllowed()
    {
        $this->assertCreateTeamProject();

        $taskId = $this->admin->createTask('Test Task', $this->projectId);
        $this->assertNotFalse($taskId);

        $this->admin->closeTask($taskId);
        $task = $this->admin->getTask($taskId);
        $this->assertEquals(0, $task['is_active']);

        $result = $this->admin->openTask($taskId);
        $this->assertTrue($result);

        $task = $this->admin->getTask($taskId);
        $this->assertEquals(1, $task['is_active'], 'Task should be open by admin');
    }
}
