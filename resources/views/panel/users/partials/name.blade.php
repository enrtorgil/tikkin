<div class="flex items-center gap-2.5">
    @include('partials.avatar', ['name' => $user->name, 'url' => $user->avatarUrl(), 'class' => 'size-8', 'text' => 'text-xs'])
    @include('partials.user-link', ['id' => $user->id, 'name' => $user->name, 'role' => $user->role])
</div>
