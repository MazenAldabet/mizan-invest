import unittest
from datetime import date, timedelta
from decimal import Decimal

from recommendations import calculate, simulate

D = Decimal


def bars(prices):
    day = date(2025, 1, 2)
    result = []
    for price in prices:
        while day.weekday() >= 5:
            day += timedelta(days=1)
        result.append({'date': str(day), 'close': str(price), 'split': '1', 'dividend': '0', 'volume': 1000000})
        day += timedelta(days=1)
    return result


class RecommendationTests(unittest.TestCase):
    def test_short_and_long_require_explicit_evidence(self):
        prices = [D(10) * D('1.005') ** i for i in range(253)]
        observations = bars(prices)
        short = calculate(observations)['signals']
        self.assertEqual(len(short), 1)
        self.assertTrue(short[0]['qualifies'])
        annual = {'revenue': '100', 'operating_income': '30', 'operating_cash_flow': '35', 'capex': '10', 'assets': '100', 'liabilities': '20'}
        long = calculate(observations, str(prices[-1] * 2), annual)['signals'][1]
        self.assertTrue(long['qualifies'])
        self.assertEqual(long['horizon'], 252)
        self.assertAlmostEqual(long['metrics']['margin_of_safety'], D('.5'))
        self.assertFalse(calculate(observations, str(prices[-1] / 2), annual)['signals'][1]['qualifies'])
        self.assertEqual(calculate(observations[:100])['signals'], [])

    def test_stop_exits_following_session_and_includes_costs(self):
        result = simulate(bars([100, 90, 80, 110]), 'short', '.05')
        self.assertEqual(result['status'], 'completed')
        self.assertEqual(result['exit_reason'], 'stop')
        self.assertEqual(result['sessions'], 2)
        self.assertEqual(result['gross_return'], D('-.2'))
        self.assertLess(result['net_return'], D('-.2'))
        self.assertEqual(result['max_drawdown'], D('-.2'))
        self.assertEqual(simulate([], 'short', '.05')['status'], 'pending')
        self.assertEqual(simulate(bars([100, 90]), 'short', '.05')['status'], 'open')

    def test_split_and_dividend_are_included_without_false_losses(self):
        observations = bars([100] + [50] * 20)
        observations[1]['split'] = '2'
        observations[2]['dividend'] = '1'
        result = simulate(observations, 'short', '.05')
        self.assertEqual(result['exit_reason'], 'horizon')
        self.assertEqual(result['gross_return'], D('.02'))
        self.assertEqual(result['max_drawdown'], D(0))
        self.assertEqual(result['sessions'], 20)

    def test_duplicate_or_large_gap_is_rejected(self):
        observations = bars([10, 11])
        observations[1]['date'] = observations[0]['date']
        with self.assertRaises(ValueError):
            calculate(observations)
