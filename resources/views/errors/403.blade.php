@include('errors.layout', ['heading' => 'You can’t open this page', 'message' => ($exception?->getMessage() ?: 'Your account does not have permission to view this page.'), 'icon' => 'alert'])
