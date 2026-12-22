<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ServiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'reference' => $this->reference,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'price' => $this->price,
            'duration_min' => $this->duration_min,
            'active' => $this->active,
            'featured' => $this->featured,
            'image_url' => $this->image_path ? Storage::disk('s3')->url($this->image_path) : null,
            'video_url' => $this->video_path ? Storage::disk('s3')->url($this->video_path) : null,
            'updated_by' => $this->updated_by,
            'updated_by_user' => $this->whenLoaded('editor', fn ($editor) => [
                'name' => $editor->name,
                'avatar' => $editor->avatar,
            ]),
            'created_at' => $this->created_at?->toJSON(),
            'updated_at' => $this->updated_at?->toJSON(),
            'version' => $this->version,
            'worker_ids' => $this->whenLoaded('workers', fn () => $this->workers->modelKeys()),
            'workers' => ServiceWorkerResource::collection($this->whenLoaded('workers')),
        ];
    }
}
