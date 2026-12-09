@php($viewer = auth()->user())
<details class="panel disclosure workspace-guide" id="workspace-help">
    <summary class="disclosure-summary"><span><x-icon name="info"/>Quick guide</span><span class="form-help">How to use your workspace</span></summary>
    <div class="disclosure-body">
        @if($viewer->isAdmin())
            <ol class="guide-steps">
                <li><strong>Set up a client and brand.</strong><p>Add the client under <a class="text-link" href="{{ route('clients.index') }}">Clients</a>, then add a brand for that client.</p></li>
                <li><strong>Create the project and assign the team.</strong><p>In <a class="text-link" href="{{ route('projects.index') }}">Projects</a>, choose a client, brand, account manager, and designers. The account manager reviews the designers’ uploads.</p></li>
                <li><strong>Give people the right access.</strong><p>Use <a class="text-link" href="{{ route('users.index') }}">People &amp; access</a> to activate accounts and assign roles. Client representatives and API developers need brand assignments.</p></li>
                <li><strong>Track the work.</strong><p>Find submitted versions in <a class="text-link" href="{{ route('approvals.index') }}">Approval queue</a>. Use <a class="text-link" href="{{ route('reports.index') }}">Reports</a> for counts and CSV downloads.</p></li>
            </ol>
        @elseif($viewer->isAccountManager())
            <ol class="guide-steps">
                <li><strong>Check your projects.</strong><p>Open <a class="text-link" href="{{ route('projects.index') }}">Projects</a> to see your assigned work and designers. Ask an administrator if an assignment is missing.</p></li>
                <li><strong>Review the submitted file.</strong><p>Open a file from <a class="text-link" href="{{ route('approvals.index') }}">Approval queue</a>. Check the preview, usage rights, and expiry date.</p></li>
                <li><strong>Approve or request changes.</strong><p>Approve the version to make it available within its usage dates. To request changes, leave a note explaining what the designer should fix.</p></li>
                <li><strong>Check the result.</strong><p>Approved files appear in the <a class="text-link" href="{{ route('assets.index', ['status' => 'available']) }}">asset library</a>. Uploads and reviews are reflected in <a class="text-link" href="{{ route('reports.index') }}">Reports</a>.</p></li>
            </ol>
        @elseif($viewer->isLeadDesigner())
            <ol class="guide-steps">
                <li><strong>Choose your project and file.</strong><p>Open <a class="text-link" href="{{ route('assets.create') }}">Upload asset</a>. Add a title and describe where the file may be used.</p></li>
                <li><strong>Send it for approval.</strong><p>Upload and submit when it is ready. Save a draft if you still need to finish the details. A draft stays out of the approval queue.</p></li>
                <li><strong>Follow the status.</strong><p>Find the file in your <a class="text-link" href="{{ route('assets.index') }}">asset library</a>. Open it to read feedback, edit a draft, or upload a revised version.</p></li>
                <li><strong>Share the approved version.</strong><p>Once approved and within its usage dates, the current file can be downloaded by people with access to its brand. A revision does not replace it until approved.</p></li>
            </ol>
        @elseif($viewer->isClientRep())
            <ol class="guide-steps">
                <li><strong>Find an approved file.</strong><p>Open your <a class="text-link" href="{{ route('assets.index') }}">asset library</a>. Search by title or narrow the list by project.</p></li>
                <li><strong>Check the preview and usage rights.</strong><p>Open the asset to see the file your team has approved and where it may be used.</p></li>
                <li><strong>Download the approved file.</strong><p>Use Download approved on the asset page. Your library only contains available files from your assigned brands.</p></li>
            </ol>
        @elseif($viewer->isApiDeveloper())
            <ol class="guide-steps">
                <li><strong>Check your assigned brands.</strong><p>An administrator assigns the brands your integration can access.</p></li>
                <li><strong>Create an access token.</strong><p>Open <a class="text-link" href="{{ route('tokens.index') }}#new-token">API access</a>, name the token, choose its permissions and expiry, then copy it once.</p></li>
                <li><strong>Make a request.</strong><p>Follow the request example on the API access page. Approved files are returned only when they belong to your assigned brands and are within their usage dates.</p></li>
            </ol>
        @else
            <ol class="guide-steps">
                <li><strong>Give your administrator your registered email.</strong><p>They will assign your role and the projects or brands you can access.</p></li>
                <li><strong>Refresh your overview after access is assigned.</strong><p>Your available pages and actions will appear automatically.</p></li>
                <li><strong>Keep your account details up to date.</strong><p>You can change your name and email in <a class="text-link" href="{{ route('profile.edit') }}">Profile</a>, or your password in <a class="text-link" href="{{ route('account.edit') }}">Session &amp; account</a>.</p></li>
            </ol>
        @endif
    </div>
</details>
