
<x-layouts.app title="Students">

    <h1>Students</h1>

    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 20px; gap: 20px;">

    <a href="{{ route('students.create') }}" class="btn">
        Create Student
    </a>

    <div style="width: 280px;">
        <label for="student-search" style="display: block;">
            Search Students
        </label>

        <input
            type="search"
            id="student-search"
            placeholder="Search by student name..."
            style="width: 100%; box-sizing: border-box;"
        >
    </div>

</div>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Actions</th>
            </tr>
        </thead>

        {{-- Student rows will be loaded using Fetch API --}}
        <tbody id="student-results">
        </tbody>
    </table>

    <div style="display: flex; justify-content: center; align-items: center; gap: 15px; margin-top: 20px;">

    <button type="button" id="previous-page" class="btn">
        Previous
    </button>

    <span id="page-info">Page 1</span>

    <button type="button" id="next-page" class="btn">
        Next
    </button>

</div>

<script>
    // Current student page
    let currentStudentPage = 1;

    // Last available student page
    let lastStudentPage = 1;

    // AbortController for cancelling previous requests
    let studentController = null;

    async function loadStudents(page = 1) {

    // Cancel previous request if still running
    if (studentController) {
        studentController.abort();
    }

    // Create a new controller
    const controller = new AbortController();
    studentController = controller;

    const search = document.querySelector('#student-search').value;

    const params = new URLSearchParams({
        search: search,
        page: page
    });

    const url = `{{ route('students.data') }}?${params.toString()}`;

    try {
        const response = await fetch(url, {
            signal: controller.signal
        });

        if (!response.ok) {
            throw new Error('Failed to load students.');
        }

        const data = await response.json();

        currentStudentPage = data.current_page;
        lastStudentPage = data.last_page;

        renderStudents(data.students);

        updateStudentPagination();

    } catch (error) {

        // Ignore cancelled requests
        if (error.name === 'AbortError') {
            return;
        }

        console.error('Error loading students:', error);
    }
}

function renderStudents(students) {

    const studentResults = document.querySelector('#student-results');

    studentResults.innerHTML = '';

    if (students.length === 0) {
        studentResults.innerHTML = `
            <tr>
                <td colspan="5">No students found.</td>
            </tr>
        `;
        return;
    }

    students.forEach(student => {
        studentResults.innerHTML += buildStudentRow(student);
    });
}
function buildStudentRow(student) {

    const csrfToken = @json(csrf_token());

    return `
        <tr>
            <td>${student.id}</td>
            <td>${student.name}</td>
            <td>${student.email}</td>
            <td>${student.phone}</td>

            <td>
                <a href="/students/${student.id}">View</a>
                <a href="/students/${student.id}/edit">Edit</a>

                <form action="/students/${student.id}"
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
function updateStudentPagination() {

    document.querySelector('#page-info').textContent =
        `Page ${currentStudentPage} of ${lastStudentPage}`;

    document.querySelector('#previous-page').disabled =
        currentStudentPage <= 1;

    document.querySelector('#next-page').disabled =
        currentStudentPage >= lastStudentPage;
}

document.addEventListener('DOMContentLoaded', function() {

    // Load the first page of students
    loadStudents(1);

});

document.querySelector('#next-page').addEventListener('click', function() {

    if (currentStudentPage < lastStudentPage) {
        loadStudents(currentStudentPage + 1);
    }

});

document.querySelector('#previous-page').addEventListener('click', function() {

    if (currentStudentPage > 1) {
        loadStudents(currentStudentPage - 1);
    }

});

// Debouncing variable
let studentSearchTimeout;

document.querySelector('#student-search').addEventListener('input', function() {

    // Clear the previous timeout
    clearTimeout(studentSearchTimeout);

    // Wait 500 milliseconds before searching
    studentSearchTimeout = setTimeout(() => {

        // Start searching from page 1
        loadStudents(1);

    }, 500);

});

</script>

</x-layouts.app>
