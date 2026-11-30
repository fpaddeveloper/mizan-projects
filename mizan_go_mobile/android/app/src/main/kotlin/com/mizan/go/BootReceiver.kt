package com.mizan.go

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import com.dexterous.flutterlocalnotifications.ScheduledNotificationBootReceiver
import org.json.JSONArray
import java.time.Duration
import java.time.Instant
import java.time.LocalDateTime
import java.time.ZoneId

/**
 * Takes the place of flutter_local_notifications' boot receiver (see AndroidManifest.xml).
 *
 * Android forgets every alarm when the phone is off or the app is updated, and the plugin books them again
 * afterwards, past ones included, which Android then rings at once: after two days off, ten adzan in a row.
 * So one-time notifications whose minute is long gone are dropped from the plugin's list first; the rest,
 * and every repeating one, are booked by the plugin as before.
 */
class BootReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        val prefs = context.getSharedPreferences(STORE, Context.MODE_PRIVATE)
        prefs.getString(STORE, null)?.let { json ->
            try {
                val kept = withoutStale(json, Instant.now())
                if (kept != json) prefs.edit().putString(STORE, kept).commit()
            } catch (e: Exception) {
                // An unexpected format: leave the list to the plugin as it is
                android.util.Log.w("MIZAN", "Could not check booked notifications: $e")
            }
        }
        ScheduledNotificationBootReceiver().onReceive(context, intent)
    }

    companion object {
        /** The plugin keeps its booked notifications under this name, in a file of the same name. */
        const val STORE = "scheduled_notifications"

        /** Late by more than this, an adzan or reminder is no longer worth ringing. */
        val GRACE: Duration = Duration.ofMinutes(5)

        private val REPEATS = listOf(
            "repeatInterval",
            "repeatIntervalMilliseconds",
            "scheduledNotificationRepeatFrequency",
            "matchDateTimeComponents",
        )

        /** [json] (the plugin's list) without the one-time notifications due before [now] minus [GRACE]. */
        fun withoutStale(json: String, now: Instant): String {
            val all = JSONArray(json)
            val kept = JSONArray()
            var dropped = 0
            for (i in 0 until all.length()) {
                val item = all.getJSONObject(i)
                val oneTime = REPEATS.none { item.has(it) && !item.isNull(it) }
                val at = if (item.has("scheduledDateTime") && item.has("timeZoneName")) {
                    LocalDateTime.parse(item.getString("scheduledDateTime"))
                        .atZone(ZoneId.of(item.getString("timeZoneName")))
                        .toInstant()
                } else {
                    null
                }
                if (oneTime && at != null && at.isBefore(now.minus(GRACE))) {
                    dropped++
                } else {
                    kept.put(item)
                }
            }
            return if (dropped == 0) json else kept.toString()
        }
    }
}
