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

        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->moveTaskPosition($this->projectId, $taskId, 2, 1, 0);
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
        $this->assertEquals(2, $task['column_id']);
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
        $this->assertEquals(2, $task['column_id']);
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

        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->closeTask($taskId);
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
        $this->assertEquals(0, $task['is_active']);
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
        $this->assertEquals(0, $task['is_active']);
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

        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->openTask($taskId);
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
        $this->assertEquals(1, $task['is_active']);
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
        $this->assertEquals(1, $task['is_active']);
    }
}
