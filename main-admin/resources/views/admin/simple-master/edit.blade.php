@extends('layouts.admin')

@section('title', 'Edit ' . $meta['singular'])

@section('content')
<div class="row mb-4">
    <div class="col-md-12">
        <h2><i class="bi bi-pencil"></i> Edit {{ $meta['singular'] }}: {{ $item->name }}</h2>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-body">
                <form action="{{ route($meta['routePrefix'] . '.update', $item) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="name" class="form-label">{{ $meta['singular'] }} Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $item->name) }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    @if($meta['extraField'])
                        <div class="mb-3">
                            <label for="{{ $meta['extraField'] }}" class="form-label">{{ $meta['extraLabel'] }}</label>
                            <input type="{{ $meta['extraType'] }}" class="form-control @error($meta['extraField']) is-invalid @enderror"
                                   id="{{ $meta['extraField'] }}" name="{{ $meta['extraField'] }}" value="{{ old($meta['extraField'], $item->{$meta['extraField']}) }}">
                            @error($meta['extraField'])<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @endif

                    <div class="mb-3">
                        <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                        <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" required>
                            <option value="1" {{ old('status', $item->status) == '1' ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ old('status', $item->status) == '0' ? 'selected' : '' }}>Inactive</option>
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="{{ route($meta['routePrefix'] . '.index') }}" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Update {{ $meta['singular'] }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
