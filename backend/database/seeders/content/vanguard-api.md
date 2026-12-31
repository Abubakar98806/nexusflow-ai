# Booking API and Integrations

Customers can book, change and track shipments from their own systems.

## Ways to connect

- REST booking API with JSON messages
- EDI 204, 210 and 214 messages over AS2 or SFTP
- Ready-made connectors for SAP S/4HANA, NetSuite and Microsoft Dynamics 365

The connectors are included in every contract. The integration desk helps with the setup, which usually takes 3 to 4 business days.

## Tracking updates by webhook

The API can send a webhook for every scan, delay and delivery. Failed calls are repeated for 24 hours with growing pauses. Every call is signed with a secret key so the receiver can check that it came from us.

## Rate limits

Each customer can send 300 requests per minute. Requests above the limit are answered with status 429 and can be repeated after one minute. Higher limits are available for customers with more than 500 shipments a day.

## Authentication

Every request needs an API key in the Authorization header. Keys can be limited to reading or to booking, and they expire after 12 months. The customer's administrator receives a reminder 30 days before a key expires.

## Labels

Labels are returned as PDF or ZPL, in the size 100 x 150 mm. A label is valid for 14 days after it was created.
