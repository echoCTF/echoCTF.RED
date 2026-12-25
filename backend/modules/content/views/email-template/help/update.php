Update an existing email template that can be used by the platform or your custom modules and scripts.

The form fields include:
* `Name`: The internal name that the platform uses to find this mail template
* `Title`: The email subject (supports PHP)
* `Html`: The HTML body of the email (supports PHP)
* `Txt`: The plain text body of the email (supports PHP)

The HTML and TXT version have the current player object assigned as the variable `$user`.

The title, HTML and TXT of these templates have the same variables:
* `emailVerify`: `$user` and `$verifyLink`
* `accountApproved`: `$user` and `$verifyLink`
* `accountRejected`: `$user`
* `emailChangeVerify`: `$user` and `$verifyLink`
* `pendingApproval`: `$user` and `$verifyLink`
* `passwordResetToken`: `$user` and `$resetLink`

Only the PHP syntax of the HTML and TXT version is checked before saving, the code is not executed.
