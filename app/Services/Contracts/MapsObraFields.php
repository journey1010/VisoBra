<?php

namespace App\Services\Contracts;

interface MapsObraFields
{
    /** Upstream response key => obras column. */
    public function getFieldMap(): array;
}
