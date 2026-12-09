@extends('layouts.app')

@section('title', 'Add Employee')
@section('page_title', 'Add Employee')
@section('breadcrumb', 'People / Employees / Add')

@section('content')
    <div class="page-head">
        <div>
            <h2>Add a new employee</h2>
            <p>Create the employee record and, optionally, a system login account.</p>
        </div>
    </div>

    @include('employees._form')
@endsection
