<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TaskController extends Controller
{
    // ១. បង្ហាញបញ្ជី Tasks ទាំងអស់ក្នុង Project ណាមួយ (Index)
  public function index(Request $request, Project $project)
{
    // ១. ពិនិត្យសិទ្ធិម្ចាស់ Project ជាមុនសិន
    if (!$this->canViewProject($request->user(), $project)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this project tasks.',
            ], 403);
        }

    // ២. ចាប់ផ្តើម Query លើ tasks របស់ project
     $query = $project->tasks()->getQuery();

    // ស្វែងរកតាមពាក្យ search (លើ title និង description)
    if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
    }

    // Filter ដាច់ដោយឡែកតាម Status (ឧទាហរណ៍: To Do, In Progress, Completed)
    if ($request->filled('status')) {
        $query->where('status', $request->status);
    }

    // Filter ដាច់ដោយឡែកតាម Priority (ឧទាហរណ៍: Low, Medium, High)
    if ($request->filled('priority')) {
        $query->where('priority', $request->priority);
    }

    $tasks = $query->latest()->paginate(15);

    // ៣. Return ទិន្នន័យដែលបាន Filter
    return response()->json([
        'success' => true,
        'data' => $query->latest()->get()
    ], 200);
}

    // ២. បង្កើត Task ថ្មីក្នុង Project (Store)
    public function store(Request $request, Project $project)
    {
        // ពិនិត្យសិទ្ធិរបស់ម្ចាស់ Project ក្នុងការបង្កើត ឬគ្រប់គ្រង Tasks។
        if (!$this->canManageProjectTasks($request->user(), $project)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to create tasks in this project.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|string|in:To Do,In Progress,Completed',
            'priority' => 'nullable|string|in:Low,Medium,High',
            'due_date' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        // បង្កើត Task ភ្ជាប់ជាមួយ Project ID
        $task = $project->tasks()->create([
            'title' => $request->title,
            'description' => $request->description,
            'status' => $request->status ?? 'To Do',
            'priority' => $request->priority ?? 'Medium',
            'due_date' => $request->due_date,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Task created successfully.',
            'data' => $task
        ], 201);
    }

    // ៣. បង្ហាញព័ត៌មានលម្អិត Task ណាមួយ (Show)
    public function show(Request $request, Project $project, Task $task)
    {
        // ពិនិត្យថា Task នេះស្ថិតក្នុង Project ហ្នឹងមែន និងពិនិត្យសិទ្ធិរបស់ User ក្នុងការមើល Project
        if ((int) $task->project_id !== (int) $project->id) {
            return response()->json([
                'success' => false,
                'message' => 'Task does not belong to this project.',
            ], 404);
        }

        if (!$this->canViewProject($request->user(), $project)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this task.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $task
        ], 200);
    }

    // ៤. កែប្រែ Task (Update)
    public function update(Request $request, Project $project, Task $task)
    {
         // ពិនិត្យថា Task នេះស្ថិតក្នុង Project ហ្នឹងមែន និងពិនិត្យសិទ្ធិរបស់ User ក្នុងការមើល Project
        if ((int) $task->project_id !== (int) $project->id) {
            return response()->json([
                'success' => false,
                'message' => 'Task does not belong to this project.',
            ], 404);
        }

        if (!$this->canManageProjectTasks($request->user(), $project)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to update tasks in this project.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|string|in:To Do,In Progress,Completed',
            'priority' => 'nullable|string|in:Low,Medium,High',
            'due_date' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $task->update($request->only([
            'title', 
            'description', 
            'status', 
            'priority', 
            'due_date'
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Task updated successfully.',
            'data' => $task
        ], 200);
    }

    // ៥. លុប Task (Destroy)
   public function destroy(Request $request, Project $project, Task $task)
    {
       if ((int) $task->project_id !== (int) $project->id) {
            return response()->json([
                'success' => false,
                'message' => 'Task does not belong to this project.',
            ], 404);
        }

        if (!$this->canManageProjectTasks($request->user(), $project)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to delete tasks in this project.',
            ], 403);
        }

        $task->delete();

        return response()->json([
            'success' => true,
            'message' => 'Task deleted successfully.'
        ], 200);
    }

    //ពិនិត្យសិទ្ធិរបស់ User ក្នុងការចូលប្រើ Team។
    private function canAccessTeam($user, Team $team): bool
    {
        if ($user->role === 'admin' || (int) $team->owner_id === (int) $user->id) {
            return true;
        }

        return $team->members()->where('users.id', $user->id)->exists();
    }

    //ពិនិត្យសិទ្ធិរបស់ User ក្នុងការមើល Project។
    private function canViewProject($user, Project $project): bool
    {
        if ($user->role === 'admin' || (int) $project->user_id === (int) $user->id) {
            return true;
        }

        if ($project->team_id) {
            $project->loadMissing('team');
            if ($project->team) {
                return $this->canAccessTeam($user, $project->team);
            }
        }

        return false;
    }

    //ពិនិត្យសិទ្ធិរបស់ User ក្នុងការគ្រប់គ្រង Tasks នៅក្នុង Project។
    private function canManageProjectTasks($user, Project $project): bool
    {
        if ($user->role === 'admin' || (int) $project->user_id === (int) $user->id) {
            return true;
        }

        if ($project->team_id) {
            $project->loadMissing('team');
            $team = $project->team;
            if (!$team) {
                return false;
            }

            if ((int) $team->owner_id === (int) $user->id) {
                return true;
            }

            $member = $team->members()->where('users.id', $user->id)->first();
            if ($member && in_array($member->pivot->role, ['lead'], true)) {
                return true;
            }
        }

        return false;
    }
}


