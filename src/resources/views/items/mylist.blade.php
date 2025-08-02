@extends('layouts.app')

@section('tab-hidden-input')
<input type="hidden" name="tab" value="mylist">
@endsection

@section('css')
<link rel="stylesheet" href="{{ asset('css/mylist.css') }}">
@endsection

@section('content')

@if (session('error'))
<div class="alert__danger">{{ session('error') }}</div>
@endif

@if (session('success'))
<div class="alert-message">{{ session('success') }}</div>
@endif

<div class="mylist-container">

    {{-- タブメニュー --}}
    <div class="tab-menu">
        <a href="{{ route('home') }}" class="tab {{ request('tab') !== 'mylist' ? 'tab-active' : 'tab-inactive' }}">
            おすすめ
        </a>
        <a href="{{ route('home', ['tab' => 'mylist', 'query' => request('query')]) }}" class="tab {{ request('tab') === 'mylist' ? 'tab-active' : 'tab-inactive' }}">
            マイリスト
        </a>
    </div>
    <hr class="tab-underline">

    {{-- 商品一覧 --}}

    <p style="color:red">item数: {{ $items->count() }}</p> ← これを追加！

    @if (!Auth::check())
    <p class="no-items login-reminder">ログインすると、マイリストを表示できます。</p>
    @elseif ($items->isEmpty())
    <p class="no-items">
        @if (!empty(request('query')))
        該当する商品が見つかりませんでした。
        @else
        現在、いいねした商品はありません。
        @endif
    </p>
    @else
    <div class="item-grid">
        @foreach ($items as $item)
        @include('components.item_card', ['item' => $item])
        @endforeach
    </div>
    @endif

</div>
@endsection