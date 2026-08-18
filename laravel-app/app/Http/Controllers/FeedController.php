<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use App\Http\Requests\StorePostRequest;
use App\Models\BloodRequest;
use App\Models\Club;
use App\Models\LinkupRequest;
use App\Models\Post;
use App\Models\PostComment;
use App\Models\PostLike;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeedController extends Controller
{
    public function index(Request $request): View
    {
        $posts = Post::query()
            ->where('type', 'home')
            ->with('user')
            ->withCount(['likes', 'comments'])
            ->latest()
            ->paginate(15);

        $likedPostIds = PostLike::where('user_id', $request->user()->id)
            ->pluck('post_id');

        foreach ($posts as $post) {
            $post->setAttribute('liked_by_viewer', $likedPostIds->contains($post->id));
        }

        $pulse = [
            'open_linkups' => LinkupRequest::where('status', 'open')->count(),
            'open_blood_requests' => BloodRequest::where('status', 'open')->count(),
            'active_clubs' => Club::count(),
        ];

        return view('feed.home', ['posts' => $posts, 'pulse' => $pulse]);
    }

    public function store(StorePostRequest $request): RedirectResponse
    {
        $request->user()->posts()->create([
            'type' => 'home',
            'content' => $request->validated('content'),
        ]);

        return redirect()->route('feed.index');
    }

    public function show(Post $post): View
    {
        $post->load(['user', 'comments.user'])->loadCount(['likes', 'comments']);

        return view('feed.show', ['post' => $post]);
    }

    public function like(Request $request, Post $post): RedirectResponse
    {
        $like = $post->likes()->where('user_id', $request->user()->id)->first();

        if ($like) {
            $like->delete();
        } else {
            $post->likes()->create(['user_id' => $request->user()->id]);
        }

        return back();
    }

    public function storeComment(StoreCommentRequest $request, Post $post): RedirectResponse
    {
        $post->comments()->create([
            'user_id' => $request->user()->id,
            'comment_text' => $request->validated('comment_text'),
        ]);

        return back();
    }

    public function destroy(Request $request, Post $post): RedirectResponse
    {
        $this->authorize('delete', $post);

        $post->delete();

        return $post->type === 'home' ? redirect()->route('feed.index') : back();
    }

    public function destroyComment(Request $request, PostComment $comment): RedirectResponse
    {
        $this->authorize('delete', $comment);

        $comment->delete();

        return back();
    }
}
