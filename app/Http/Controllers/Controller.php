<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    /** Standard success envelope. */
    protected function ok(mixed $data = null, string $message = 'Operation successful', array $extra = []): JsonResponse
    {
        return response()->json(array_merge([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'errors' => null,
        ], $extra));
    }

    /** Standard error envelope. */
    protected function fail(string $message = 'Operation failed', mixed $errors = null, int $status = 422): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => null,
            'errors' => $errors,
        ], $status);
    }

    /**
     * Manual JSON pagination driven by POST body (no ?page=, no links()).
     *
     * @param  callable|null  $map  transform each row into an array
     */
    protected function paginate(Builder $query, Request $request, ?callable $map = null, array $extra = []): JsonResponse
    {
        $perPage = (int) $request->input('per_page', 10);
        $perPage = max(1, min($perPage, 100));
        $page = max(1, (int) $request->input('page', 1));

        $total = (clone $query)->count();
        $lastPage = (int) max(1, ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        $rows = $query->offset($offset)->limit($perPage)->get();
        $data = $map ? $rows->map($map)->all() : $rows->all();

        return response()->json(array_merge([
            'success' => true,
            'message' => 'Operation successful',
            'data' => $data,
            'errors' => null,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => $lastPage,
                'next_page' => $page < $lastPage ? $page + 1 : null,
                'prev_page' => $page > 1 ? $page - 1 : null,
            ],
        ], $extra));
    }
}
