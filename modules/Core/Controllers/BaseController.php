<?php

namespace Modules\Core\Controllers;

use App\Http\Controllers\Controller;
use Modules\Core\Traits\ApiResponseTrait;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;

abstract class BaseController extends Controller
{
    use AuthorizesRequests, ValidatesRequests, ApiResponseTrait;

    protected $service;
    protected $repository;
    protected string $resourceClass = '';

    protected function getApiVersion(Request $request): string
    {
        $path = $request->path();

        if (preg_match('/^v(\d+)/', $path, $matches)) {
            return 'v' . $matches[1];
        }

        return config('api.default_version', 'v1');
    }

    protected function getPerPage(Request $request): int
    {
        return $request->get('per_page', 15);
    }

    protected function formatResource($data)
    {
        if (!empty($this->resourceClass) && $data) {
            return new $this->resourceClass($data);
        }
        return $data;
    }

    protected function formatCollection($data)
    {
        if (!empty($this->resourceClass)) {
            return $this->resourceClass::collection($data);
        }
        return $data;
    }
}
