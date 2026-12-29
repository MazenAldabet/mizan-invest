"""Native MT5 is deliberately absent in automated tests."""
import json
import unittest
from types import SimpleNamespace
from unittest.mock import Mock, patch

from broker.mt5_probe import ProbeError, probe


PATH = r"C:\Trading\terminal64.exe"
LOGIN = 123456789
SERVER = "Broker-Demo"


class ProbeTests(unittest.TestCase):
    def setUp(self):
        self.mt = Mock(spec=[
            "initialize", "terminal_info", "account_info", "positions_get", "orders_get",
            "history_orders_get", "history_deals_get", "symbol_info", "symbol_info_tick",
            "copy_rates_from_pos", "shutdown", "ACCOUNT_TRADE_MODE_DEMO", "TIMEFRAME_D1",
        ])
        self.mt.ACCOUNT_TRADE_MODE_DEMO = 0
        self.mt.TIMEFRAME_D1 = 16408
        self.mt.initialize.return_value = True
        self.mt.terminal_info.return_value = SimpleNamespace(
            connected=True, path=r"C:\Trading", build=123, trade_allowed=False,
            tradeapi_disabled=True,
        )
        self.mt.account_info.return_value = SimpleNamespace(
            login=LOGIN, server=SERVER, trade_mode=0, currency="USD",
            balance=1000, equity=1000, margin_free=1000, margin_mode=0,
            trade_allowed=False, trade_expert=False, name="private account",
        )
        self.mt.positions_get.return_value = ()
        self.mt.orders_get.return_value = ()
        self.mt.history_orders_get.return_value = ()
        self.mt.history_deals_get.return_value = ()

    def test_explicit_binding_and_sanitized_snapshot(self):
        self.mt.positions_get.return_value = (SimpleNamespace(
            symbol="TEST", volume=1, type=0, price_open=10, profit=1, ticket=123456789,
            comment="private metadata",
        ),)
        report = probe(self.mt, PATH, LOGIN, SERVER)
        self.mt.initialize.assert_called_once_with(PATH, login=LOGIN, server=SERVER, timeout=5000)
        self.mt.shutdown.assert_called_once()
        self.assertEqual(report["mode"], "demo")
        self.assertEqual(report["account"]["equity"], "1000")
        self.assertEqual(report["positions"][0]["lots"], "1")
        encoded = json.dumps(report)
        for value in (SERVER, str(LOGIN), PATH, "private"):
            self.assertNotIn(value, encoded)

    def test_live_contest_or_wrong_identity_never_reads_positions(self):
        account = self.mt.account_info.return_value
        for field, invalid in (("trade_mode", 2), ("trade_mode", 1),
                               ("login", 999), ("server", "Another")):
            with self.subTest(field=field, invalid=invalid):
                saved = getattr(account, field)
                setattr(account, field, invalid)
                with self.assertRaises(ProbeError):
                    probe(self.mt, PATH, LOGIN, SERVER)
                setattr(account, field, saved)
        self.mt.positions_get.assert_not_called()
        self.assertEqual(self.mt.shutdown.call_count, 4)

    def test_switch_during_collection_discards_report(self):
        account = self.mt.account_info.return_value
        switched = SimpleNamespace(**vars(account))
        switched.trade_mode = 2
        self.mt.account_info.side_effect = [account, switched]
        with self.assertRaisesRegex(ProbeError, "demo_required"):
            probe(self.mt, PATH, LOGIN, SERVER)
        self.mt.shutdown.assert_called_once()

    def test_wrong_terminal_rejected_before_reading_identity(self):
        self.mt.terminal_info.return_value.path = r"C:\Other"
        with self.assertRaisesRegex(ProbeError, "terminal_mismatch"):
            probe(self.mt, PATH, LOGIN, SERVER)
        self.mt.account_info.assert_not_called()

    @patch("broker.mt5_probe.time.sleep")
    def test_retry_revalidates_identity_and_is_bounded(self, sleep):
        self.mt.initialize.side_effect = [False, True]
        probe(self.mt, PATH, LOGIN, SERVER)
        self.assertEqual(self.mt.initialize.call_count, 2)
        self.assertEqual(self.mt.shutdown.call_count, 2)
        sleep.assert_called_once_with(1)
        self.mt.initialize.side_effect = None
        self.mt.history_deals_get.return_value = None
        with self.assertRaisesRegex(ProbeError, "account_history_unavailable"):
            probe(self.mt, PATH, LOGIN, SERVER)
        self.assertEqual(self.mt.initialize.call_count, 4)

    def test_selected_instrument_and_complete_bars_only(self):
        self.mt.symbol_info.return_value = SimpleNamespace(
            name="TEST", select=True, currency_profit="USD", exchange="TEST",
            trade_mode=4, trade_contract_size=1, volume_min=1, volume_max=100,
            volume_step=1, trade_tick_size=0.01, trade_stops_level=1,
            trade_freeze_level=0, filling_mode=1,
        )
        self.mt.symbol_info_tick.return_value = SimpleNamespace(
            time_msc=1700000000000, bid=10, ask=10.1,
        )
        self.mt.copy_rates_from_pos.return_value = [
            {"time": 1700000000, "open": 10, "high": 11, "low": 9, "close": 10, "tick_volume": 1}
        ]
        report = probe(self.mt, PATH, LOGIN, SERVER, ["TEST"], bars=1)
        self.mt.copy_rates_from_pos.assert_called_once_with("TEST", self.mt.TIMEFRAME_D1, 1, 1)
        self.assertEqual(report["instruments"][0]["quote"]["ask"], "10.1")
        self.mt.symbol_info_tick.return_value.ask = 9
        with self.assertRaisesRegex(ProbeError, "invalid_quote"):
            probe(self.mt, PATH, LOGIN, SERVER, ["TEST"])
        self.mt.symbol_info.return_value.select = False
        with self.assertRaisesRegex(ProbeError, "instrument_not_selected"):
            probe(self.mt, PATH, LOGIN, SERVER, ["TEST"])

    def test_invalid_binding_or_range_never_connects(self):
        for path, login, server in (("terminal.exe", LOGIN, SERVER), (PATH, 0, SERVER), (PATH, LOGIN, "")):
            with self.assertRaises(ProbeError):
                probe(self.mt, path, login, server)
        with self.assertRaises(ProbeError):
            probe(self.mt, PATH, LOGIN, SERVER, days=31)
        self.mt.initialize.assert_not_called()


if __name__ == "__main__":
    unittest.main()
