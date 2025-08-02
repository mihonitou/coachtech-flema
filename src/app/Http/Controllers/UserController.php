<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Http\Requests\ProfileRequest;
use App\Models\User;



class UserController extends Controller
{
    // プロフィール画面の表示
    public function show(Request $request)
    {
        $user = Auth::user();
        $tab = $request->get('page', 'sell');

        // 出品商品
        $listedItems = $user->items()->latest()->get();

        $purchasedItems = $user->purchases()
            ->with('item')
            ->latest()
            ->get()
            ->pluck('item')
            ->unique('id')  // ← ここで item の重複を排除
            ->values();     // ← インデックスを0から振り直し（Bladeでの表示崩れ防止）

        return view('user.show', compact('user', 'tab', 'listedItems', 'purchasedItems'));
    }

    // プロフィール編集画面の表示
    public function edit()
    {
        $user = Auth::user();
        return view('user.edit', compact('user'));
    }

    // プロフィール更新処理
    public function update(ProfileRequest $request)
    {
        /** @var User $user */
        $user = Auth::user();

        // 画像アップロード処理
        if ($request->hasFile('profile_image')) {
            // 古い画像を削除
            if ($user->profile_image && Storage::disk('public')->exists($user->profile_image)) {
                Storage::disk('public')->delete($user->profile_image);
            }

            // 新しい画像を保存
            $path = $request->file('profile_image')->store('profile_images', 'public');
            $user->profile_image = $path;
        }

        // 残りの項目を更新
        $user->fill($request->only(['name', 'postal_code', 'address', 'building']));

        // プロフィール完了フラグを true に
        $user->profile_completed = true;

        // 保存
        $user->save();

        return redirect()->route('home')->with('success', 'プロフィールを更新しました。');
    }
}
