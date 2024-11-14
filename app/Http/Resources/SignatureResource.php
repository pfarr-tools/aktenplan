<?php

namespace App\Http\Resources;

use App\Models\Signature;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SignatureResource extends JsonResource
{
    protected $children = false;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {

        $data = [
            'sign' => $this->sign,
            'title' => $this->title,
            'folder_path' => $this->folder_path,
            'color' => $this->color,
            'parent' => new SignatureResource($this->parent),
            'keywords' => KeywordResource::collection($this->keywords),
            'old_signatures' => OldSignatureResource::collection($this->oldSignatures),
        ];

        if ($this->children) {
            $children = Signature::where('sign', 'like', $this->sign . '%')->where('sign', '!=', $this->sign)->get();
            $data['children'] = [];
            foreach ($children as $child) {
                $data['children'][] = (new SignatureResource($child))->setChildren(true);
            }
        }

        return $data;
    }

    public function setChildren(bool $children): SignatureResource
    {
        $this->children = $children;
        return $this;
    }


}
