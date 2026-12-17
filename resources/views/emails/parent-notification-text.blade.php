Hello {{ $parentName }},

You have a new notification from the Autism Early Screening Support System (AESS):

{{ $notificationMessage }}
@if ($actionUrl)

{{ $actionLabel }}: {{ $actionUrl }}
@endif

Regards,
AESS Support Team
