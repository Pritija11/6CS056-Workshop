
@extends('layouts.app')

@section('title', 'Courses')

@section('content')

    <h1>Courses</h1>

    {{-- Create Course and Search --}}
    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 20px; gap: 20px;">

        <a href="{{ route('courses.create') }}" class="btn">
            Create Course
        </a>

        <div style="width: 280px; margin: 0;">
            <label for="course-search" style="display: block;">
                Search Courses
            </label>

            <input
                type="search"
                id="course-search"
                placeholder="Search by course name..."
                style="width: 100%; box-sizing: border-box;"
            >
        </div>

    </div>

    {{-- Courses Table --}}
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Duration</th>
                <th>Fee</th>
                <th>Difficulty</th>
                <th>Active</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody id="course-results">
            @forelse($courses as $course)
                <tr>
                    <td>{{ $course->id }}</td>
                    <td>{{ $course->name }}</td>
                    <td>{{ $course->duration }} weeks</td>
                    <td>{{ number_format($course->fee, 2) }}</td>
                    <td>{{ $course->difficulty }}</td>
                    <td>{{ $course->is_active ? 'Yes' : 'No' }}</td>

                    <td>
                        <a href="{{ route('courses.show', $course) }}">View</a>
                        <a href="{{ route('courses.edit', $course) }}">Edit</a>
                        <x-delete-form :action="route('courses.destroy', $course)" />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">No courses found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Course Search using Fetch API --}}
    <script>
        const searchInput = document.querySelector('#course-search');
        const courseResults = document.querySelector('#course-results');

        // Debouncing variable
        let searchTimeout;

        // AbortController variable
        let courseController = null;

        async function searchCourses(search) {

            // Cancel the previous request if it is still running
            if (courseController) {
                courseController.abort();
            }

            // Create a new controller for this request
            const controller = new AbortController();
            courseController = controller;

            const params = new URLSearchParams({
                search: search
            });

            const url = `{{ route('courses.search') }}?${params.toString()}`;

            try {
                const response = await fetch(url, {
    signal: controller.signal
});

// Check whether the request was successful
if (!response.ok) {
    throw new Error('Something went wrong while fetching courses.');
}

const courses = await response.json();

                courseResults.innerHTML = '';

                if (courses.length === 0) {
                    courseResults.innerHTML = `
                        <tr>
                            <td colspan="7">No courses found.</td>
                        </tr>
                    `;
                    return;
                }

                courses.forEach(course => {
                    courseResults.innerHTML += buildTableRow(course);
                });

            } catch (error) {

                // Ignore errors caused by cancelling a request
                if (error.name === 'AbortError') {
                    return;
                }

                console.error('Error searching courses:', error);
            }
        }

        // Debouncing
        searchInput.addEventListener('input', function() {

            // Clear previous timeout
            clearTimeout(searchTimeout);

            // Wait 500 milliseconds before searching
            searchTimeout = setTimeout(() => {
                searchCourses(this.value);
            }, 500);

        });

        // Build table row
        function buildTableRow(course) {

            const csrfToken = @json(csrf_token());

            return `
                <tr>
                    <td>${course.id}</td>
                    <td>${course.name}</td>
                    <td>${course.duration} weeks</td>
                    <td>Rs. ${Number(course.fee).toFixed(2)}</td>
                    <td>${course.difficulty}</td>
                    <td>${course.is_active ? 'Yes' : 'No'}</td>

                    <td>
                        <a href="/courses/${course.id}">View</a>
                        <a href="/courses/${course.id}/edit">Edit</a>

                        <form action="/courses/${course.id}"
                              method="POST"
                              class="inlineform"
                              onsubmit="return confirm('Are you sure you want to delete this record?')">

                            <input type="hidden" name="_token" value="${csrfToken}">
                            <input type="hidden" name="_method" value="DELETE">

                            <button type="submit" class="btn">Delete</button>
                        </form>
                    </td>
                </tr>
            `;
        }
    </script>

@endsection
