<?php

namespace Tests\Support;

trait ReadsJobs
{
    protected function prop(object $object, string $name): mixed
    {
        return (new \ReflectionProperty($object, $name))->getValue($object);
    }
}
