package com.mizan.go

import org.json.JSONArray
import org.junit.Assert.assertEquals
import org.junit.Assert.assertSame
import org.junit.Test
import java.time.Instant

class BootReceiverTest {
    // 4 December 2026, 12:00 in Jakarta
    private val now = Instant.parse("2026-12-04T05:00:00Z")

    private fun adzan(id: Int, at: String) =
        """{"id":$id,"title":"Adzan","scheduledDateTime":"$at","timeZoneName":"UTC"}"""

    private fun ids(json: String): List<Int> {
        val array = JSONArray(json)
        return (0 until array.length()).map { array.getJSONObject(it).getInt("id") }
    }

    @Test
    fun dropsOneTimeNotificationsLongPast() {
        val json = "[" + listOf(
            adzan(1000, "2026-12-02T22:12:00"), // two days ago
            adzan(1001, "2026-12-03T05:00:00"),
            adzan(1002, "2026-12-04T05:30:00"), // later today
            adzan(1010, "2026-12-05T22:12:00"),
        ).joinToString(",") + "]"

        assertEquals(listOf(1002, 1010), ids(BootReceiver.withoutStale(json, now)))
    }

    @Test
    fun keepsOnesJustMissedAndRepeatingOnes() {
        val json = "[" + listOf(
            adzan(1000, "2026-12-04T04:57:00"), // three minutes late: still rings
            """{"id":5,"scheduledDateTime":"2026-12-01T01:00:00","timeZoneName":"UTC","matchDateTimeComponents":"time"}""",
            """{"id":6,"repeatInterval":"daily","calledAt":1}""",
        ).joinToString(",") + "]"

        assertSame(json, BootReceiver.withoutStale(json, now))
    }

    @Test
    fun readsTheTimeInItsOwnZone() {
        // 11:58 in Jakarta is 04:58 UTC: two minutes ago, so it stays
        val json = """[{"id":1000,"scheduledDateTime":"2026-12-04T11:58:00","timeZoneName":"Asia/Jakarta"}]"""

        assertEquals(listOf(1000), ids(BootReceiver.withoutStale(json, now)))
    }
}
