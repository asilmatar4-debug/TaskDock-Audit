<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        $tasks = auth()->user()->allTasksCreated;
        return view('tasks.index', compact('tasks'));
    }

    public function myTasks(){
        $tasks = auth()->user()->assignedTasks;
        $overdueTasks = $tasks->where('due_date', '<', Carbon::today())
                          ->where('status', '!=', 'completed')
                          ->count();

        $upcomingTasks = $tasks->where('due_date', '>=', Carbon::today())
                           ->where('status', '!=', 'completed')
                           ->count();

        return view('tasks.mytasks', compact('tasks', 'overdueTasks', 'upcomingTasks'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
        
        $admin_id = auth()->user()->id;
        $users = auth()->user()->createdUsers;
        $projects = auth()->user()->projects;
        return view('tasks.create', compact('users', 'projects', 'admin_id'));
    }

    private function assignmentRules(User $admin): array
    {
        return [
            'project_id' => ['required', 'integer', Rule::exists('projects', 'id')->where('user_id', $admin->id)],
            'assigned_to' => [
                'nullable', 'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query
                    ->where('created_by', $admin->id)->orWhere('id', $admin->id)),
            ],
        ];
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
        $request->validate([
            ...$this->assignmentRules($request->user()),
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'priority' => 'required|in:low,medium,high',
            'status' => 'required|in:pending,in_progress,completed',
            'due_date' => 'nullable|date',
        ]);

        Task::create([
            'project_id' => $request->project_id,
            'assigned_to' => $request->assigned_to,
            'title' => $request->title,
            'description' => $request->description,
            'priority' => $request->priority,
            'status' => $request->status,
            'due_date' => $request->due_date,
            'created_by' => auth()->user()->id,
        ]);
        return redirect()->route('tasks.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Task $task)
    {
        $this->authorize('update', $task);
        $admin_id = auth()->user()->id;
        $users = auth()->user()->createdUsers;
        $projects = auth()->user()->projects;
        return view('tasks.edit', compact('task', 'users', 'projects', 'admin_id'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Task $task)
    {
        $this->authorize('update', $task);
        $request->validate([
            ...$this->assignmentRules($request->user()),
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'priority' => 'required|in:low,medium,high',
            'status' => 'required|in:pending,in_progress,completed',
            'due_date' => 'nullable|date',
        ]);
        $task->update([
            'project_id' => $request->project_id,
            'assigned_to' => $request->assigned_to,
            'title' => $request->title,
            'description' => $request->description,
            'priority' => $request->priority,
            'status' => $request->status,
            'due_date' => $request->due_date,
        ]);
        return redirect()->route('tasks.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Task $task)
    {
        $this->authorize('delete', $task);
        $task->delete();
        return redirect()->route('tasks.index');
    }
}
