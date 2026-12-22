New SkillBridge contact form message

Name: {{ $contact['name'] }}
Email: {{ $contact['email'] }}
Subject: {{ $contact['subject'] ?? 'Not provided' }}

Message:
{{ $contact['message'] }}
