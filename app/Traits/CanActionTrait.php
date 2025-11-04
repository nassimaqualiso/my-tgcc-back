<?php

namespace App\Traits;

trait CanActionTrait
{
    public function checkCanEdit()
    {
        return (
            request()->user()->hasAnyRole(['super admin', 'admin']) ||
            $this->responsible_id == request()->user()->id ||
            $this->created_by == request()->user()->id
        );
    }

    public function checkCanAdd()
    {
        return (
            request()->user()->hasAnyRole(['super admin', 'admin']) ||
            $this->responsible_id == request()->user()->id
        );
    }
}
