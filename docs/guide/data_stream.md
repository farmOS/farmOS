# Data stream notifications

Suppose a greenhouse sensor sends a temperature reading to farmOS every
five minutes. You want an email when the temperature stays above 30 °C for
two readings in a row, but you only want one email per hot spell.

## Set up an email notification

Start with a [Data Stream](../model/type/data_stream.md) that receives
temperatures in degrees Celsius. Open the Data Stream and note the number
in its URL. For example, the ID of `/data_stream/42` is `42`.

1. Open **Notifications** in the farm settings, select **Data Streams**,
   and click **Add notification**. If the tab is missing, ask your
   administrator about the **farmOS Data Stream Notification** module
   and your permissions.
2. Enter a **Label** such as *Greenhouse too hot*, check **Enabled**, and
   enter the **Data stream ID**.
3. Set **Activation threshold** to `2` and **Deactivation threshold** to
   `1`. These numbers count consecutive readings.
4. Under **Condition**, select **Numeric** and click **Add Condition**.
   Choose `>` and enter `30` as the **Threshold**. Use the same units as
   the sensor.
5. Under **Delivery**, select **Email** and click **Add Delivery**.
   Enter one email address per line. Set **Delivery interval** to `0`
   and save the notification.

## Check when emails will arrive

Start with an inactive notification. For readings of
`31, 32, 33, 30, 31, 32`, expect two emails, one at each `32`.

- The first `32` activates the notification and sends an email. The next
  reading of `33` keeps it active without sending another email.
- The reading of `30` makes it inactive because the condition is strictly
  greater than 30 and the deactivation threshold is one reading.
- The next two readings above 30 activate it again and send a second email.

To receive an email for every matching reading once the notification is
active, set **Delivery interval** to `1`. An interval of `2` sends an email
on activation and then on every second matching reading after that.

On the notification list, **Enabled** means farmOS checks incoming readings.
The **Active** column shows whether the notification is currently triggered.
If readings stop arriving, farmOS has no new value to check. Check the
latest reading on the Data Stream when troubleshooting a missing email.
