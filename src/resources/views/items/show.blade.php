@extends('layouts.app')

@section('css')
<link rel="stylesheet" href="{{ asset('css/items_show.css') }}">
@endsection

@section('content')
@php use Illuminate\Support\Str; @endphp

<div class="item-detail-container">
    {{-- 商品画像 --}}
    <div class="item-image-box">
        <img src="{{ Str::startsWith($item->image_path, 'http') ? $item->image_path : asset('storage/' . $item->image_path) }}"
            alt="{{ $item->name }}" class="item-image">
    </div>

    {{-- 商品情報 --}}
    <div class="item-info-box">
        <h1 class="item-name">{{ $item->name }}</h1>
        <div class="brand-name">{{ $item->brand_name }}</div>
        <div class="item-price">¥{{ number_format($item->price) }} <span class="tax">（税込）</span></div>

        {{-- いいね & コメント数セクション --}}
        <div class="item-stats">
            {{-- いいねボタン --}}
            <button class="like-button" data-item-id="{{ $item->id }}">
                <i class="{{ $userLiked ? 'fas' : 'far' }} fa-star"></i>
                <span class="like-count">{{ $likeCount }}</span>
            </button>

            {{-- コメント数 --}}
            <span class="comment-icon">💬 {{ $commentCount }}</span>

            {{-- ✅ デバッグ表示 --}}
            <p style="color: red;">
                [DEBUG] likeCount: {{ $likeCount }}, userLiked: {{ $userLiked ? 'true' : 'false' }}
            </p>
        </div>


        {{-- CSRFトークンをJSで使えるようにmetaタグで埋め込み --}}
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <a href="{{ route('purchase.show', $item->id) }}" class="purchase-btn">購入手続きへ</a>

        {{-- 商品説明 --}}
        <h2 class="section-title">商品説明</h2>
        <div class="description">
            @if (!empty($item->color))
            <p><strong>カラー：</strong>{{ $item->color }}</p>
            @endif
            <p>{!! nl2br(e($item->description)) !!}</p>
        </div>

        {{-- 商品の情報 --}}
        <h2 class="section-title">商品の情報</h2>
        <div class="item-details">
            <div><strong>カテゴリー：</strong>
                @foreach($item->categories as $category)
                <span class="category-badge">{{ $category->name }}</span>
                @endforeach
            </div>
            <div><strong>商品の状態：</strong>{{ $item->status }}</div>
        </div>

        {{-- コメント表示 --}}
        <div class="comments-section">
            <h2 class="section-title">コメント ({{ $item->comments->count() }})</h2>

            {{-- コメント一覧 --}}
            @foreach($item->comments as $comment)
            <div class="comment-box">

                {{-- プロフィール画像またはデフォルトアイコン --}}
                @if ($comment->user->profile_image)
                <img src="{{ Str::startsWith($comment->user->profile_image, 'http') ? $comment->user->profile_image : asset('storage/' . $comment->user->profile_image) }}"
                    alt="プロフィール画像" class="user-icon-img">
                @else
                <div class="user-icon-default"></div>
                @endif

                <div class="comment-content">
                    <strong>{{ $comment->user->name }}</strong>
                    <p>{{ $comment->comment }}</p>
                </div>
            </div>
            @endforeach

            {{-- コメントフォーム --}}
            @if (Auth::check())
            <form method="POST" action="{{ route('items.comment', $item->id) }}" class="comment-form">
                @csrf
                <label class="comment-title" for="comment">商品へのコメント</label>
                <textarea name="comment" id="comment" rows="4" required>{{ old('comment') }}</textarea>

                @error('comment')
                <p class="error">{{ $message }}</p>
                @enderror

                <button type="submit" class="comment-submit-btn">コメントを送信する</button>
            </form>
            @else
            <p class="login-reminder">コメントするにはログインしてください。</p>
            @endif
        </div>

    </div>
</div>



@endsection

@section('js')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const likeButtons = document.querySelectorAll('.like-button');

        likeButtons.forEach(button => {
            button.addEventListener('click', function() {
                const itemId = this.dataset.itemId;

                console.log('itemId:', itemId); // ← ログ出力はデバッグに便利なので残しておく


                const icon = this.querySelector('i');
                const likeCountSpan = this.querySelector('.like-count');

                fetch(`/item/${itemId}/like`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        },
                        body: JSON.stringify({})
                    })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('いいね処理失敗');
                        }
                        return response.json();
                    })
                    .then(data => {
                        // アイコンのクラス切り替え
                        if (data.status === 'added') {
                            icon.classList.remove('far');
                            icon.classList.add('fas');
                        } else {
                            icon.classList.remove('fas');
                            icon.classList.add('far');
                        }

                        // いいね数の更新
                        if (likeCountSpan) {
                            likeCountSpan.textContent = data.likeCount;
                        }
                    })
                    .catch(error => {
                        console.error('通信エラー:', error);
                    });
            });
        });
    });
</script>

@endsection