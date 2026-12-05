<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Reward;
use App\Models\HistoryClaim;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class RewardController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $rewards = Reward::paginate(5);
        return view('admin.rewards.index', compact('rewards'));
    }

    public function main()
    {
        $rewards = Reward::all();
        return view('rewards.index', compact('rewards'));
    }

    public function redeem(Request $request, $id)
    {
        $userId = Auth::id();
        if (!$userId) {
            return redirect()->back()->with('error', 'Silakan login terlebih dahulu.');
        }

        $errorMessage = null;

        DB::transaction(function () use ($userId, $id, &$errorMessage) {
            $user = User::where('id', $userId)->lockForUpdate()->first();
            $reward = Reward::where('id', $id)->lockForUpdate()->first();

            if (!$user || !$reward) {
                $errorMessage = 'User atau reward tidak ditemukan.';
                return;
            }

            if ($reward->stock < 1) {
                $errorMessage = 'Stock reward habis.';
                return;
            }

            $userPoints = (int) ($user->points ?? 0);
            if ($userPoints < $reward->points_required) {
                $errorMessage = 'Poin kamu tidak cukup untuk menukar reward ini.';
                return;
            }

            $reward->decrement('stock');
            $user->decrement('points', $reward->points_required);

            HistoryClaim::create([
                'user_id' => $user->id,
                'reward_id' => $reward->id,
            ]);
        });

        if ($errorMessage) {
            return redirect()->back()->with('error', $errorMessage);
        }

        return redirect()->back()->with('success', 'Reward berhasil diredeem!');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.rewards.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'reward_name' => 'required|string|max:255',
            'reward_description' => 'nullable|string',
            'points_required' => 'required|integer|min:1',
            'stock' => 'required|integer|min:0',
            'reward_image' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $disk = config('filesystems.default') !== 'local' ? config('filesystems.default') : 'public';
        $storedPath = $request->file('reward_image')->store('rewards', $disk);
        $imageUrlOrPath = $disk === 'public'
            ? 'storage/' . $storedPath
            : Storage::disk($disk)->url($storedPath);

        Reward::create([
            'reward_name' => $validatedData['reward_name'],
            'reward_description' => $validatedData['reward_description'] ?? null,
            'points_required' => $validatedData['points_required'],
            'stock' => $validatedData['stock'],
            'reward_image' => $imageUrlOrPath,
        ]);

        return redirect()->route('admin.rewards.index')->with('success', 'Rewards berhasil ditambahkan');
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
        $reward = Reward::findOrFail($id);
        return view('admin.rewards.edit', compact('reward'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $reward = Reward::findOrFail($id);

        $validatedData = $request->validate([
            'reward_name' => 'required|string|max:255',
            'reward_description' => 'nullable|string',
            'points_required' => 'required|integer|min:1',
            'stock' => 'required|integer|min:0',
            'reward_image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if ($request->hasFile('reward_image')) {
            if ($reward->reward_image && str_starts_with($reward->reward_image, 'storage/')) {
                Storage::disk('public')->delete(substr($reward->reward_image, strlen('storage/')));
            }

            $disk = config('filesystems.default') !== 'local' ? config('filesystems.default') : 'public';
            $storedPath = $request->file('reward_image')->store('rewards', $disk);
            $validatedData['reward_image'] = $disk === 'public'
                ? 'storage/' . $storedPath
                : Storage::disk($disk)->url($storedPath);
        } else {
            $validatedData['reward_image'] = $reward->reward_image;
        }

        $reward->update($validatedData);

        return redirect()->route('admin.rewards.index')->with('success', 'Reward berhasil diperbarui');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $rewards = Reward::findOrFail($id);

        if ($rewards->reward_image && str_starts_with($rewards->reward_image, 'storage/')) {
            Storage::disk('public')->delete(substr($rewards->reward_image, strlen('storage/')));
        }

        $rewards->delete();

        return redirect()->route('admin.rewards.index')->with('success', 'Reward berhasil dihapus');
    }
}
