<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\Achievement;

class AchievementController extends Controller
{


    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $achievements = Achievement::paginate(5);
        return view('admin.achievements.index', compact('achievements'));
        
    }

    public function main()
    {
        $achievements = Achievement::paginate(5);
        return view('achievements.index', compact('achievements'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.achievements.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:1000',
            'icon' => 'required|image|mimes:jpeg,png,jpg|max:2048',
            'category' => 'nullable|string|max:255',
            'points_needed' => 'required|integer|min:0',
            'points_awarded' => 'required|integer|min:0',
        ]);

        $disk = config('filesystems.default') !== 'local' ? config('filesystems.default') : 'public';
        $storedPath = $request->file('icon')->store('achievements', $disk);
        $iconUrlOrPath = $disk === 'public'
            ? 'storage/' . $storedPath
            : Storage::disk($disk)->url($storedPath);

        Achievement::create(array_merge($validated, ['icon' => $iconUrlOrPath]));

        return redirect()->route('admin.achievements.index')->with('success', 'Achievement created successfully.');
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
    public function edit(string $id)
    {
        $achievement = Achievement::findOrFail($id);
        return view('admin.achievements.edit', compact('achievement'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $achievement = Achievement::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:1000',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'category' => 'nullable|string|max:255',
            'points_needed' => 'required|integer|min:0',
            'points_awarded' => 'required|integer|min:0',
        ]);

        if ($request->hasFile('icon')) {
            if ($achievement->icon && str_starts_with($achievement->icon, 'storage/')) {
                Storage::disk('public')->delete(substr($achievement->icon, strlen('storage/')));
            }

            $disk = config('filesystems.default') !== 'local' ? config('filesystems.default') : 'public';
            $storedPath = $request->file('icon')->store('achievements', $disk);
            $validated['icon'] = $disk === 'public'
                ? 'storage/' . $storedPath
                : Storage::disk($disk)->url($storedPath);
        }

        $achievement->update($validated);

        return redirect()->route('admin.achievements.index')->with('success', 'Achievement updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $achievement = Achievement::findOrFail($id);
        $achievement->delete();

        return redirect()->route('admin.achievements.index')->with('success', 'Achievement deleted successfully.');
    }
}
