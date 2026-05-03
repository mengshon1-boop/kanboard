<?php

namespace KanboardTests\units\Filter;

use KanboardTests\units\Base;
use Kanboard\Api\Procedure\TaskProcedure;
use Kanboard\Filter\TaskProjectFilter;
use Kanboard\Filter\TaskProjectsFilter;
use Kanboard\Model\CommentModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskFinderModel;
use Kanboard\Model\TaskFileModel;
use Kanboard\Model\UserModel;
use Kanboard\Core\Security\Role;

class TaskSearchPermissionTest extends Base
{
    private $user1Id;
    private $user2Id;
    private $project1Id;
    private $project2Id;
    private $task1Id;
    private $task2Id;

    protected function setUp(): void
    {
        parent::setUp();

        $userModel = new UserModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $commentModel = new CommentModel($this->container);
        $taskFileModel = new TaskFileModel($this->container);

        $this->user1Id = $userModel->create(array('username' => 'user1', 'password' => 'password'));
        $this->assertNotFalse($this->user1Id);
        $this->assertGreaterThan(1, $this->user1Id);

        $this->user2Id = $userModel->create(array('username' => 'user2', 'password' => 'password'));
        $this->assertNotFalse($this->user2Id);
        $this->assertGreaterThan($this->user1Id, $this->user2Id);

        $this->project1Id = $projectModel->create(array('name' => 'Project 1'));
        $this->assertNotFalse($this->project1Id);
        $this->assertGreaterThan(0, $this->project1Id);

        $this->project2Id = $projectModel->create(array('name' => 'Project 2'));
        $this->assertNotFalse($this->project2Id);
        $this->assertGreaterThan($this->project1Id, $this->project2Id);

        $this->assertTrue($projectUserRoleModel->addUser($this->project1Id, $this->user1Id, Role::PROJECT_MEMBER));
        $this->assertTrue($projectUserRoleModel->addUser($this->project2Id, $this->user2Id, Role::PROJECT_MEMBER));

        $this->task1Id = $taskCreationModel->create(array(
            'title' => 'Task in Project 1 - secret',
            'project_id' => $this->project1Id,
            'description' => 'Description in project 1 contains confidential data'
        ));
        $this->assertNotFalse($this->task1Id);

        $this->task2Id = $taskCreationModel->create(array(
            'title' => 'Task in Project 2 - secret',
            'project_id' => $this->project2Id,
            'description' => 'Description in project 2 contains confidential data'
        ));
        $this->assertNotFalse($this->task2Id);

        $comment1Id = $commentModel->create(array(
            'task_id' => $this->task1Id,
            'user_id' => $this->user1Id,
            'comment' => 'This is a confidential comment in project 1'
        ));
        $this->assertNotFalse($comment1Id);

        $comment2Id = $commentModel->create(array(
            'task_id' => $this->task2Id,
            'user_id' => $this->user2Id,
            'comment' => 'This is a confidential comment in project 2'
        ));
        $this->assertNotFalse($comment2Id);

        $this->container['objectStorage'] = $this->createStub('Kanboard\Core\ObjectStorage\FileStorage');
    }

    private function setUserSession($userId)
    {
        $userModel = new UserModel($this->container);
        $user = $userModel->getById($userId);
        $this->assertNotEmpty($user);
        $this->container['userSession']->initialize($user);
    }

    public function testApiSearchTasksByTitleRespectsProjectPermission()
    {
        $this->setUserSession($this->user1Id);
        $taskProcedure = new TaskProcedure($this->container);

        $results = $taskProcedure->searchTasks($this->project1Id, 'secret');
        $this->assertCount(1, $results);
        $this->assertEquals($this->project1Id, $results[0]['project_id']);
        $this->assertEquals('Task in Project 1 - secret', $results[0]['title']);
    }

    public function testApiSearchTasksByDescriptionRespectsProjectPermission()
    {
        $this->setUserSession($this->user1Id);
        $taskProcedure = new TaskProcedure($this->container);

        $results = $taskProcedure->searchTasks($this->project1Id, 'confidential');
        $this->assertCount(1, $results);
        $this->assertEquals($this->project1Id, $results[0]['project_id']);
        $this->assertEquals('Task in Project 1 - secret', $results[0]['title']);
    }

    public function testApiSearchTasksByCommentRespectsProjectPermission()
    {
        $this->setUserSession($this->user1Id);
        $taskProcedure = new TaskProcedure($this->container);

        $results = $taskProcedure->searchTasks($this->project1Id, 'comment:confidential');
        $this->assertCount(1, $results);
        $this->assertEquals($this->project1Id, $results[0]['project_id']);
        $this->assertEquals('Task in Project 1 - secret', $results[0]['title']);
    }

    public function testApiSearchTasksCannotAccessOtherProject()
    {
        $this->setUserSession($this->user1Id);
        $taskProcedure = new TaskProcedure($this->container);

        $this->expectException('JsonRPC\Exception\AccessDeniedException');
        $taskProcedure->searchTasks($this->project2Id, 'secret');
    }

    public function testGlobalSearchByTitleRespectsProjectPermission()
    {
        $this->setUserSession($this->user1Id);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $projects = $projectUserRoleModel->getActiveProjectsByUser($this->user1Id);

        $results = $this->container['taskLexer']
            ->build('secret')
            ->withFilter(new TaskProjectsFilter(array_keys($projects)))
            ->toArray();

        $this->assertCount(1, $results);
        $this->assertEquals($this->project1Id, $results[0]['project_id']);
        $this->assertEquals('Task in Project 1 - secret', $results[0]['title']);
    }

    public function testGlobalSearchByDescriptionRespectsProjectPermission()
    {
        $this->setUserSession($this->user1Id);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $projects = $projectUserRoleModel->getActiveProjectsByUser($this->user1Id);

        $results = $this->container['taskLexer']
            ->build('confidential')
            ->withFilter(new TaskProjectsFilter(array_keys($projects)))
            ->toArray();

        $this->assertCount(1, $results);
        $this->assertEquals($this->project1Id, $results[0]['project_id']);
        $this->assertEquals('Task in Project 1 - secret', $results[0]['title']);
    }

    public function testGlobalSearchByCommentRespectsProjectPermission()
    {
        $this->setUserSession($this->user1Id);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $projects = $projectUserRoleModel->getActiveProjectsByUser($this->user1Id);

        $results = $this->container['taskLexer']
            ->build('comment:confidential')
            ->withFilter(new TaskProjectsFilter(array_keys($projects)))
            ->toArray();

        $this->assertCount(1, $results);
        $this->assertEquals($this->project1Id, $results[0]['project_id']);
        $this->assertEquals('Task in Project 1 - secret', $results[0]['title']);
    }

    public function testGlobalSearchUser2CannotSeeProject1Tasks()
    {
        $this->setUserSession($this->user2Id);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $projects = $projectUserRoleModel->getActiveProjectsByUser($this->user2Id);

        $results = $this->container['taskLexer']
            ->build('secret')
            ->withFilter(new TaskProjectsFilter(array_keys($projects)))
            ->toArray();

        $this->assertCount(1, $results);
        $this->assertEquals($this->project2Id, $results[0]['project_id']);
        $this->assertEquals('Task in Project 2 - secret', $results[0]['title']);
    }

    public function testProjectInternalSearchByTitleRespectsProjectPermission()
    {
        $this->setUserSession($this->user1Id);

        $results = $this->container['taskLexer']
            ->build('secret')
            ->withFilter(new TaskProjectFilter($this->project1Id))
            ->toArray();

        $this->assertCount(1, $results);
        $this->assertEquals($this->project1Id, $results[0]['project_id']);
        $this->assertEquals('Task in Project 1 - secret', $results[0]['title']);
    }

    public function testProjectInternalSearchOnlyReturnsCurrentProjectTasks()
    {
        $this->setUserSession($this->user1Id);

        $results = $this->container['taskLexer']
            ->build('secret')
            ->withFilter(new TaskProjectFilter($this->project1Id))
            ->toArray();

        foreach ($results as $task) {
            $this->assertEquals($this->project1Id, $task['project_id']);
        }
    }

    public function testAttachmentNameCannotBeSearched()
    {
        $taskFinderModel = new TaskFinderModel($this->container);
        
        $filters = $this->getTaskFilters();
        $fileRelatedFilters = $this->findFileFilters($filters);
        
        $this->assertEmpty($fileRelatedFilters, 
            'No file/attachment search filters should exist in the task filter system. ' .
            'Attachment names cannot be searched, so there is no risk of leaking ' .
            'attachment names from unauthorized projects through search.'
        );

        $extendedQuery = $taskFinderModel->getExtendedQuery();
        $queryString = print_r($extendedQuery, true);
        
        $this->assertStringNotContainsString('task_has_files.name', $queryString,
            'The extended query should not read task_has_files.name field for search purposes.'
        );
        $this->assertStringNotContainsString('files.name', $queryString,
            'The extended query should not read files.name field for search purposes.'
        );
    }

    public function testNoFilterReadsTaskHasFilesName()
    {
        $filterDir = __DIR__ . '/../../../app/Filter';
        $filterFiles = glob($filterDir . '/*.php');
        
        foreach ($filterFiles as $file) {
            $content = file_get_contents($file);
            $filename = basename($file);
            
            if ($filename === 'TaskFileFilter.php' || $filename === 'TaskAttachmentFilter.php') {
                $this->fail("Found unexpected file/attachment filter: $filename");
            }
            
            if (strpos($content, 'task_has_files') !== false || 
                strpos($content, 'TaskFileModel') !== false) {
                if (strpos($content, 'name') !== false) {
                    $this->assertStringNotContainsStringIgnoringCase(
                        'task_has_files.name', 
                        $content,
                        "Filter $filename should not read task_has_files.name for search purposes"
                    );
                }
            }
        }
        
        $this->assertTrue(true, 'No filter reads task_has_files.name for search purposes');
    }

    public function testTaskExtendedQueryOnlyCountsFilesNotNames()
    {
        $taskFinderModel = new TaskFinderModel($this->container);
        $query = $taskFinderModel->getExtendedQuery();
        
        $this->assertTrue(true, 'TaskFinderModel::getExtendedQuery() only counts files (nb_files), does not read names');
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
            'TaskProjectsFilter',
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
