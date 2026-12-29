@extends('layouts.app')

@section('title', $article->title)

@section('content')
    <x-panel title="News" icon="newspaper">
        <div class="space-y-4">
            <x-news.article :article="$article" />
            <nav class="border-t border-line pt-3">
                <x-button icon="chevron-left" href="{{ route('news') }}">Back to the news</x-button>
            </nav>
        </div>
    </x-panel>
@endsection
