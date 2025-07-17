<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

use App\Models\Item;
use App\Http\Requests\CommentRequest;
use App\Http\Requests\ExhibitionRequest;


class ItemController extends Controller
{
    public function index(Request $request)
    {
        if (Auth::check()) {
            /** @var \App\Models\User $user */
            $user = Auth::user();

            if (!$user->hasVerifiedEmail()) {
                return redirect()->route('verification.notice');
            }
        }

        $tab = $request->query('tab');
        Log::info('tabの値: ' . $tab);  // ← tabの中身をログ出力

        $query = $request->query('query');
        Log::info('現在のtabの値: ' . var_export($tab, true));
        if ($tab === 'mylist') {
            Log::info('=== indexメソッドに入りました ===');


            if (Auth::check()) {

                $items = Item::whereHas('likedBy', function ($q) {
                    $q->where('user_id', auth()->id()); // 自分がいいねした商品
                })
                    ->where('user_id', '<>', auth()->id()) // 自分が出品した商品を除外
                    ->when($query, function ($q) use ($query) {
                    Log::info('検索キーワード: ' . $query); // ← ログ出力追加！
                    $q->where('name', 'like', '%' . $query . '%'); // 部分一致検索
                    })
                    ->latest()
                    ->get();

                Log::info('マイリストに表示される商品数: ' . $items->count());

            } else {

                $likedIds = session()->get('guest_likes', []);

                Log::info('ゲストのいいねID一覧: ' . implode(',', $likedIds));

                $items = Item::whereIn('id', $likedIds)
                    ->when($query, function ($q) use ($query) {
                    Log::info('検索キーワード: ' . $query);
                    $q->where('name', 'like', "%{$query}%");
                    })
                    ->latest()
                    ->get();
            }

                Log::info('ゲストのマイリスト商品数: ' . $items->count());


            return view('items.mylist', compact('items'));
        }


        // おすすめタブ（自分の出品を除外）
        $items = Item::when(auth()->check(), function ($q) {
            $q->where('user_id', '<>', auth()->id());
        })
            ->when($query, function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%");
            })
            ->latest()
            ->get();

        return view('items.index', compact('items'));
    }



    public function show(Item $item)
    {
        // リレーションをロード（Eager Loading）
        $item->load(['categories', 'comments.user', 'likes']);

        // コメント数は共通
        $commentCount = $item->comments->count();



        $likeCount = $item->likes()->count(); // DBから取得


        // ★ いいね済みかどうか（ログイン or ゲスト）
        $userLiked = auth()->check()
            ? $item->likes->contains('user_id', auth()->id())
            : in_array($item->id, session('guest_likes', []));

        return view('items.show', compact(
            'item',
            'likeCount',
            'commentCount',
            'userLiked'
        ));
    }

    public function toggleLike(Item $item)
    {
        Log::info('toggleLike start. item_id: ' . $item->id . ', user_id: ' . Auth::id());

        if (Auth::check()) {
            $user = Auth::user();

            // 既にいいね済みか確認
            $existing = $item->likes()->where('user_id', $user->id);

            if ($existing->exists()) {
                // いいねを解除
                $existing->delete();
                $status = 'removed';
            } else {
                // いいねを追加
                $item->likes()->create([
                    'user_id' => $user->id,
                ]);
                $status = 'added';
            }

            return response()->json([
                'status' => $status,
                'likeCount' => $item->likes()->count(),
            ]);
        }

        // 🔽 ゲストユーザー処理（セッションで管理）
        $guestLikes = session()->get('guest_likes', []);

        // 商品IDを整数化しておく（型のズレ防止）
        $itemId = (int) $item->id;

        if (!in_array($itemId, $guestLikes)) {
            $guestLikes[] = $itemId;
            session()->put('guest_likes', $guestLikes);
            $status = 'added';
        } else {
            // 削除するときも整数で比較
            $guestLikes = array_filter($guestLikes, fn($id) => (int)$id !== $itemId);
            session()->put('guest_likes', array_values($guestLikes));
            $status = 'removed';
        }

        // ゲストでも仮の likeCount を返す（セッション内で管理されたIDの数）
        return response()->json([
            'status' => $status,
            'likeCount' => count($guestLikes),
        ]);
    }



    public function addComment(CommentRequest $request, Item $item)
    {
        $item->comments()->create([
            'user_id' => auth()->id(),
            'comment' => $request->input('comment'),
        ]);

        return redirect()->route('items.show', $item)->with('success', 'コメントを投稿しました。');
    }

    public function create()
    {
        return view('items.create'); // 出品画面 Blade
    }

    public function store(ExhibitionRequest $request)
    {
        $validated = $request->validated();

        // 画像アップロード
        $imagePath = $request->file('image')->store('item_images', 'public');

        // 商品登録
        $item = Item::create([
            'user_id' => auth()->id(),
            'image_path' => $imagePath, // ✅ テーブルのカラム名に一致
            'name' => $validated['name'],
            'brand_name' => $request->input('brand'), // ✅ brand_nameに合わせる
            'description' => $validated['description'],
            'price' => $validated['price'],
            'status' => $validated['status'],
            'sold' => false, // ✅ これを追加
        ]);

        // カテゴリの関連付け
        $item->categories()->sync($validated['categories']);

        return redirect('/')->with('success', '商品を出品しました。');
    }
}
