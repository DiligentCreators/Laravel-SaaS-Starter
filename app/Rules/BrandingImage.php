<?php

namespace App\Rules;

use App\Branding\BrandAssets;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Translation\PotentiallyTranslatedString;

class BrandingImage implements ValidationRule
{
    public function __construct(
        private int $maxKilobytes = 1024,
        private int $maxWidth = 2048,
        private int $maxHeight = 2048,
        private bool $allowIcon = true,
    ) {}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            $fail('Upload a PNG, JPG, WebP, or ICO image.');

            return;
        }

        if ($value->getSize() > ($this->maxKilobytes * 1024)) {
            $fail('The image must be '.$this->maxKilobytes.' KB or smaller.');

            return;
        }

        $inspected = app(BrandAssets::class)->inspect($value);

        if ($inspected === null) {
            $fail('Upload a PNG, JPG, WebP, or ICO image. SVG files are not allowed.');

            return;
        }

        if (! $this->allowIcon && $inspected['extension'] === 'ico') {
            $fail('Upload a PNG, JPG, or WebP image.');

            return;
        }

        if ($inspected['width'] > $this->maxWidth || $inspected['height'] > $this->maxHeight) {
            $fail('The image must be at most '.$this->maxWidth.' by '.$this->maxHeight.' pixels.');
        }
    }
}
