<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Service for managing user operations.
 */
class UserService
{
    /**
     * Get all users with pagination.
     *
     * @param  int  $perPage  Number of users per page
     */
    public function getAllUsersPaginated(int $perPage = 50): LengthAwarePaginator
    {
        return User::orderBy('name')->paginate($perPage);
    }

    /**
     * Get all users without current user.
     *
     * @param  User  $currentUser  The user to exclude
     */
    public function getUsersExcept(User $currentUser): Collection
    {
        return User::where('id', '!=', $currentUser->id)
            ->orderBy('name')
            ->get();
    }

    /**
     * Find user by ID.
     *
     * @throws ModelNotFoundException
     */
    public function findById(int $userId): User
    {
        return User::findOrFail($userId);
    }
}
