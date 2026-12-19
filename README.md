# AWS Simple Email Service for Invision Community

AWS Simple Email Service for Invision Community sends all of your community's email through the [Amazon Simple Email Service (SES)](https://aws.amazon.com/ses/) API. When enabled, it replaces whichever mail delivery method is configured in the ACP. It also receives bounce and complaint notifications from Amazon Simple Notification Service (SNS) and applies the actions you choose to the affected members, which helps protect your sending reputation and deliverability.

## Features

- Sends all outgoing community email through the Amazon SES API, overriding the native delivery method (PHP mail, SMTP, SendGrid, Postmark) while enabled.
- Turn SES delivery on or off with a single setting.
- Verified identity checking: if the sending address does not match one of your verified identities, the default sending address is used instead, so third-party applications do not send from unverified domains.
- Optional SES configuration set support.
- Bounce and complaint handling through REST API endpoints that receive SNS notifications. SNS subscriptions are confirmed automatically and message signatures are validated.
- Separate actions for soft bounces, hard bounces, and complaints: do nothing, move to a group, set as validating, flag as spammer, delete, temporarily ban, or unsubscribe from admin emails and newsletters.
- Per-type processing conditions (act immediately, or only after repeated events within a time window) and an option to ignore administrators and moderators.
- Outgoing, bounce, and complaint logs in the ACP, with a scheduled task to prune old logs.

## Requirements

- Invision Community 5
- PHP 8.2 or later
- An AWS account with Amazon SES (and Amazon SNS for bounce and complaint handling)
- An IAM user with programmatic access and the `AmazonSESFullAccess` and `AmazonSNSFullAccess` policies
- A valid license key for this application

## Installation

1. Purchase a license and download the application package (`.tar` file) from [Deschutes Design Group](https://deschutesdesigngroup.com).
2. In the Admin Control Panel, go to **System > Site Features > Applications**.
3. Click **Install**, upload the `.tar` file, and follow the prompts.

## Configuration

ACP settings are under the **AWS Email** tab.

### Settings

- **License**: your **License Key**. Debug data about the license status is shown for support use.
- **Enabled**: send all email through AWS SES. This overrides the native email settings.
- **Access Key** and **Secret Key**: credentials for your IAM user.
- **Region**: the AWS region identifier where SES is set up (for example `us-east-1`).
- **Config Set Name**: optional SES configuration set to use when sending.
- **Verified Identities**: the email addresses or domains verified in SES.
- **Default Sending Email Address**: the verified address used when the sender does not match a verified identity.

### Bounces and Complaints

- **Bounces**: Soft Bounces and Hard Bounces tabs, each with Process Conditions, Ignore For Admins/Moderators, the action to take, and the group to move members to.
- **Complaints**: the same options for complaint notifications.
- **Logs**: outgoing, bounce, and complaint logs, plus **Prune Settings** for how long logs are kept.

### Setting up Amazon SES for sending

1. In the AWS Console, open IAM and create (or choose) a user with programmatic access. Attach the `AmazonSESFullAccess` policy.
2. Enter the user's **Access Key** and **Secret Key** in the application settings.
3. In Amazon SES, choose your region and enter its identifier in the **Region** setting.
4. Under **Verified Identities**, add the domain or email addresses you will send from, and add the DKIM records to your DNS. Do not change your MX records.
5. Enter the same identities in the **Verified Identities** setting, and set the **Default Sending Email Address**.
6. New SES accounts start in the sandbox, where you can only send to verified recipients. Request production access from AWS when you are ready.
7. Use the Invision Community **Test Email Settings** feature to confirm that email is sent. Results appear in the application's logs.

### Setting up bounce and complaint notifications

1. Attach the `AmazonSNSFullAccess` policy to the same IAM user.
2. In Amazon SNS, create two Standard topics: one for bounces and one for complaints.
3. In Amazon SES, open your verified identity, go to **Notifications**, and set the bounce and complaint feedback notifications to the new topics. Enable **Include original email headers**.
4. In the Invision Community ACP, go to **System > REST & OAuth**, create an API key with access to the AWS Simple Email Service endpoints (Bounce Notifications and Complaint Notifications), and enable logging for them.
5. In Amazon SNS, create an HTTPS subscription for each topic, pointing to the matching endpoint with your API key, for example `https://example.com/api/awsses/bounces?key=APIKEY` and `https://example.com/api/awsses/complaints?key=APIKEY`. Do not enable raw message delivery.
6. The application confirms the subscriptions automatically. If a subscription does not show as Confirmed, check the endpoint URL and API key.

To test, send a test email to `bounce@simulator.amazonses.com` and `complaint@simulator.amazonses.com`, then check the bounce and complaint logs.

See [Amazon SES pricing](https://aws.amazon.com/ses/pricing/) for AWS costs.

## Support

For support, licensing, and other questions, visit [https://deschutesdesigngroup.com](https://deschutesdesigngroup.com).

## License

This is source-available software, free to use. You may install and run it on your own sites and contribute improvements back through issues and pull requests. You may not copy, redistribute, resell, or use any part of it in other works without written permission from Deschutes Design Group LLC. See [LICENSE.md](LICENSE.md) for the full terms.
