<?php

namespace KanboardTests\integration;

class ProcedureAuthorizationTest extends BaseProcedureTest
{
    public function testApiCredentialDoNotHaveAccessToUserCredentialProcedure()
    {
        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->app->getMe();
    }

    public function testUserCredentialDoNotHaveAccessToAdminProcedures()
    {
        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->getUser(1);
    }

    public function testManagerCredentialDoNotHaveAccessToAdminProcedures()
    {
        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->getAllProjects();
    }

    public function testUserCredentialDoNotHaveAccessToManagerProcedures()
    {
        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->createProject('Team project creation are only for app managers');
    }

    public function testAppManagerCanCreateTeamProject()
    {
        $this->assertNotFalse($this->manager->createProject('Team project created by app manager'));
    }

    public function testAdminManagerCanCreateTeamProject()
    {
        $projectId = $this->admin->createProject('Team project created by admin');
        $this->assertNotFalse($projectId);

        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->assertNotNull($this->manager->getProjectById($projectId));
    }

    public function testProjectManagerCanUpdateHisProject()
    {
        $projectId = $this->manager->createProject(array(
            'name' => 'Team project can be updated',
            'owner_id' => $this->managerUserId,
        ));

        $this->assertNotFalse($projectId);
        $this->assertEquals('project-manager', $this->app->getProjectUserRole($projectId, $this->managerUserId));
        $this->assertNotNull($this->manager->getProjectById($projectId));

        $this->assertTrue($this->manager->updateProject($projectId, 'My team project have been updated'));
    }

    public function testProjectAuthorizationForbidden()
    {
        $projectId = $this->manager->createProject('A team project without members');
        $this->assertNotFalse($projectId);

        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->getProjectById($projectId);
    }

    public function testProjectAuthorizationGranted()
    {
        $projectId = $this->manager->createProject(array(
            'name' => 'A team project with members',
            'owner_id' => $this->managerUserId,
        ));

        $this->assertNotFalse($projectId);

        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId));
        $this->assertNotNull($this->user->getProjectById($projectId));
    }

    public function testActionAuthorizationForbidden()
    {
        $projectId = $this->manager->createProject(array(
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ));

        $this->assertNotFalse($projectId);

        $actionId = $this->manager->createAction($projectId, 'task.move.column', '\Kanboard\Action\TaskCloseColumn', array('column_id' => 1));
        $this->assertNotFalse($actionId);

        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->removeAction($projectId);
    }

    public function testActionAuthorizationForbiddenBecauseNotProjectManager()
    {
        $projectId = $this->manager->createProject(array(
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ));

        $this->assertNotFalse($projectId);

        $actionId = $this->manager->createAction($projectId, 'task.move.column', '\Kanboard\Action\TaskCloseColumn', array('column_id' => 1));
        $this->assertNotFalse($actionId);

        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-member'));

        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->removeAction($actionId);
    }

    public function testActionAuthorizationGranted()
    {
        $projectId = $this->manager->createProject(array(
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ));

        $this->assertNotFalse($projectId);

        $actionId = $this->manager->createAction($projectId, 'task.move.column', '\Kanboard\Action\TaskCloseColumn', array('column_id' => 1));
        $this->assertNotFalse($actionId);

        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-manager'));
        $this->assertTrue($this->user->removeAction($actionId));
    }

    public function testCategoryAuthorizationForbidden()
    {
        $projectId = $this->manager->createProject(array(
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ));

        $this->assertNotFalse($projectId);

        $categoryId = $this->manager->createCategory($projectId, 'Test');
        $this->assertNotFalse($categoryId);

        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->removeCategory($categoryId);
    }

    public function testCategoryAuthorizationForbiddenBecauseNotProjectManager()
    {
        $projectId = $this->manager->createProject(array(
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ));

        $this->assertNotFalse($projectId);

        $categoryId = $this->manager->createCategory($projectId, 'Test');
        $this->assertNotFalse($categoryId);

        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-member'));
        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->removeCategory($categoryId);
    }

    public function testCategoryAuthorizationGranted()
    {
        $projectId = $this->manager->createProject(array(
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ));

        $this->assertNotFalse($projectId);

        $categoryId = $this->manager->createCategory($projectId, 'Test');
        $this->assertNotFalse($categoryId);

        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-manager'));
        $this->assertTrue($this->user->removeCategory($categoryId));
    }

    public function testColumnAuthorizationForbidden()
    {
        $projectId = $this->manager->createProject(array(
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ));

        $this->assertNotFalse($projectId);

        $columnId = $this->manager->addColumn($projectId, 'Test');
        $this->assertNotFalse($columnId);

        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->removeColumn($columnId);
    }

    public function testColumnAuthorizationForbiddenBecauseNotProjectManager()
    {
        $projectId = $this->manager->createProject(array(
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ));

        $this->assertNotFalse($projectId);

        $columnId = $this->manager->addColumn($projectId, 'Test');
        $this->assertNotFalse($columnId);

        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-member'));
        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->removeColumn($columnId);
    }

    public function testColumnAuthorizationGranted()
    {
        $projectId = $this->manager->createProject(array(
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ));

        $this->assertNotFalse($projectId);

        $columnId = $this->manager->addColumn($projectId, 'Test');
        $this->assertNotFalse($columnId);

        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-manager'));
        $this->assertTrue($this->user->removeColumn($columnId));
    }

    public function testCommentAuthorizationForbidden()
    {
        $projectId = $this->manager->createProject(array(
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ));

        $this->assertNotFalse($projectId);
        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-viewer'));

        $taskId = $this->manager->createTask('My Task', $projectId);
        $this->assertNotFalse($taskId);

        $commentId = $this->manager->createComment($taskId, $this->managerUserId, 'My comment');
        $this->assertNotFalse($commentId);

        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->updateComment($commentId, 'something else');
    }

    public function testCommentAuthorizationGranted()
    {
        $projectId = $this->manager->createProject(array(
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ));

        $this->assertNotFalse($projectId);
        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-member'));

        $taskId = $this->user->createTask('My Task', $projectId);
        $this->assertNotFalse($taskId);

        $commentId = $this->user->createComment($taskId, $this->userUserId, 'My comment');
        $this->assertNotFalse($commentId);

        $this->assertTrue($this->user->updateComment($commentId, 'something else'));
    }

    public function testSubtaskAuthorizationForbidden()
    {
        $projectId = $this->manager->createProject(array(
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ));

        $this->assertNotFalse($projectId);
        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-viewer'));

        $taskId = $this->manager->createTask('My Task', $projectId);
        $this->assertNotFalse($taskId);

        $subtaskId = $this->manager->createSubtask($taskId, 'My subtask');
        $this->assertNotFalse($subtaskId);

        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $this->user->removeSubtask($subtaskId);
    }

    public function testSubtaskAuthorizationGranted()
    {
        $projectId = $this->manager->createProject(array(
            'name' => 'Test Project',
            'owner_id' => $this->managerUserId,
        ));

        $this->assertNotFalse($projectId);
        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-member'));

        $taskId = $this->user->createTask('My Task', $projectId);
        $this->assertNotFalse($taskId);

        $subtaskId = $this->manager->createSubtask($taskId, 'My subtask');
        $this->assertNotFalse($subtaskId);

        $this->assertTrue($this->user->removeSubtask($subtaskId));
    }

    public function testProjectViewerCannotCreateComment()
    {
        $projectId = $this->manager->createProject(array(
            'name' => 'Test Project for Viewer Comment',
            'owner_id' => $this->managerUserId,
        ));

        $this->assertNotFalse($projectId);
        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-viewer'));

        $taskId = $this->manager->createTask('My Task', $projectId);
        $this->assertNotFalse($taskId);

        $initialComments = $this->manager->getAllComments($taskId);
        $this->assertCount(0, $initialComments);

        $exceptionCaught = false;
        try {
            $this->user->createComment($taskId, $this->userUserId, 'Comment from viewer');
        } catch (\JsonRPC\Exception\AccessDeniedException $e) {
            $exceptionCaught = true;
        }

        $this->assertTrue($exceptionCaught, 'Expected AccessDeniedException was not thrown');

        $finalComments = $this->manager->getAllComments($taskId);
        $this->assertCount(0, $finalComments, 'Comment was created despite access denial');
    }

    public function testProjectViewerCannotCreateSubtask()
    {
        $projectId = $this->manager->createProject(array(
            'name' => 'Test Project for Viewer Subtask',
            'owner_id' => $this->managerUserId,
        ));

        $this->assertNotFalse($projectId);
        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-viewer'));

        $taskId = $this->manager->createTask('My Task', $projectId);
        $this->assertNotFalse($taskId);

        $initialSubtasks = $this->manager->getAllSubtasks($taskId);
        $this->assertCount(0, $initialSubtasks);

        $exceptionCaught = false;
        try {
            $this->user->createSubtask($taskId, 'Subtask from viewer');
        } catch (\JsonRPC\Exception\AccessDeniedException $e) {
            $exceptionCaught = true;
        }

        $this->assertTrue($exceptionCaught, 'Expected AccessDeniedException was not thrown');

        $finalSubtasks = $this->manager->getAllSubtasks($taskId);
        $this->assertCount(0, $finalSubtasks, 'Subtask was created despite access denial');
    }

    public function testProjectViewerCannotCreateTaskFile()
    {
        $projectId = $this->manager->createProject(array(
            'name' => 'Test Project for Viewer Task File',
            'owner_id' => $this->managerUserId,
        ));

        $this->assertNotFalse($projectId);
        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-viewer'));

        $taskId = $this->manager->createTask('My Task', $projectId);
        $this->assertNotFalse($taskId);

        $initialFiles = $this->manager->getAllTaskFiles($taskId);
        $this->assertCount(0, $initialFiles);

        $exceptionCaught = false;
        try {
            $this->user->createTaskFile($projectId, $taskId, 'test.txt', base64_encode('test content'));
        } catch (\JsonRPC\Exception\AccessDeniedException $e) {
            $exceptionCaught = true;
        }

        $this->assertTrue($exceptionCaught, 'Expected AccessDeniedException was not thrown');

        $finalFiles = $this->manager->getAllTaskFiles($taskId);
        $this->assertCount(0, $finalFiles, 'Task file was created despite access denial');
    }

    public function testProjectViewerCannotUpdateTask()
    {
        $projectId = $this->manager->createProject(array(
            'name' => 'Test Project for Viewer Task Update',
            'owner_id' => $this->managerUserId,
        ));

        $this->assertNotFalse($projectId);
        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-viewer'));

        $originalTitle = 'Original Task Title';
        $originalDescription = 'Original description';
        $taskId = $this->manager->createTask($originalTitle, $projectId, '', 0, 0, 0, '', $originalDescription);
        $this->assertNotFalse($taskId);

        $initialTask = $this->manager->getTask($taskId);
        $this->assertEquals($originalTitle, $initialTask['title']);
        $this->assertEquals($originalDescription, $initialTask['description']);

        $newTitle = 'Modified Title by Viewer';
        $newDescription = 'Modified description by viewer';

        $exceptionCaught = false;
        try {
            $this->user->updateTask($taskId, $newTitle, null, null, null, $newDescription);
        } catch (\JsonRPC\Exception\AccessDeniedException $e) {
            $exceptionCaught = true;
        }

        $this->assertTrue($exceptionCaught, 'Expected AccessDeniedException was not thrown');

        $finalTask = $this->manager->getTask($taskId);
        $this->assertEquals($originalTitle, $finalTask['title'], 'Task title was modified despite access denial');
        $this->assertEquals($originalDescription, $finalTask['description'], 'Task description was modified despite access denial');
    }

    public function testProjectMemberCanCreateComment()
    {
        $projectId = $this->manager->createProject(array(
            'name' => 'Test Project for Member Comment',
            'owner_id' => $this->managerUserId,
        ));

        $this->assertNotFalse($projectId);
        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-member'));

        $taskId = $this->manager->createTask('My Task', $projectId);
        $this->assertNotFalse($taskId);

        $initialComments = $this->manager->getAllComments($taskId);
        $this->assertCount(0, $initialComments);

        $commentId = $this->user->createComment($taskId, $this->userUserId, 'Comment from member');
        $this->assertNotFalse($commentId);

        $finalComments = $this->manager->getAllComments($taskId);
        $this->assertCount(1, $finalComments);
        $this->assertEquals('Comment from member', $finalComments[0]['comment']);
    }

    public function testProjectMemberCanCreateSubtask()
    {
        $projectId = $this->manager->createProject(array(
            'name' => 'Test Project for Member Subtask',
            'owner_id' => $this->managerUserId,
        ));

        $this->assertNotFalse($projectId);
        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-member'));

        $taskId = $this->manager->createTask('My Task', $projectId);
        $this->assertNotFalse($taskId);

        $initialSubtasks = $this->manager->getAllSubtasks($taskId);
        $this->assertCount(0, $initialSubtasks);

        $subtaskId = $this->user->createSubtask($taskId, 'Subtask from member');
        $this->assertNotFalse($subtaskId);

        $finalSubtasks = $this->manager->getAllSubtasks($taskId);
        $this->assertCount(1, $finalSubtasks);
        $this->assertEquals('Subtask from member', $finalSubtasks[0]['title']);
    }

    public function testProjectMemberCanUpdateTask()
    {
        $projectId = $this->manager->createProject(array(
            'name' => 'Test Project for Member Task Update',
            'owner_id' => $this->managerUserId,
        ));

        $this->assertNotFalse($projectId);
        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-member'));

        $originalTitle = 'Original Task Title';
        $originalDescription = 'Original description';
        $taskId = $this->manager->createTask($originalTitle, $projectId, '', 0, 0, 0, '', $originalDescription);
        $this->assertNotFalse($taskId);

        $initialTask = $this->manager->getTask($taskId);
        $this->assertEquals($originalTitle, $initialTask['title']);

        $newTitle = 'Modified Title by Member';
        $newDescription = 'Modified description by member';

        $result = $this->user->updateTask($taskId, $newTitle, null, null, null, $newDescription);
        $this->assertTrue($result);

        $finalTask = $this->manager->getTask($taskId);
        $this->assertEquals($newTitle, $finalTask['title']);
        $this->assertEquals($newDescription, $finalTask['description']);
    }
}
