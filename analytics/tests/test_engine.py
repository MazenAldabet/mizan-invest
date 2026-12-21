import unittest
from decimal import Decimal as D

from engine import SCORE_WEIGHTS, dcf, evaluate_sharia, relative_pe, score_components


class FinancialTests(unittest.TestCase):
    def test_exact_sharia_threshold_fails(self):
        result = evaluate_sharia("pass", D(1), D(100), D(33), D(10), D(10), D(100))
        self.assertEqual(result["status"], "fail")
        self.assertEqual(result["checks"]["debt"]["ratio"], D("0.33"))

    def test_unknown_evidence_remains_unknown(self):
        result = evaluate_sharia("unknown", D(1), D(100), D(30), D(10), D(10), D(100))
        self.assertEqual(result["status"], "unknown")

    def test_pass_requires_review(self):
        result = evaluate_sharia("pass", D(1), D(100), D(30), D(10), D(10), D(100))
        self.assertEqual(result["status"], "pass")
        self.assertTrue(result["requires_review"])

    def test_dcf_golden_fixture(self):
        result = dcf([D(10)] * 5, D("10.25"), D(".10"), D(".025"), D(5), D(20), D(0), D(10))
        self.assertEqual(result["enterprise_value"].quantize(D(".01")), D("122.77"))
        self.assertEqual(result["fair_value"].quantize(D(".01")), D("10.78"))

    def test_rejects_invalid_discount_spread(self):
        with self.assertRaises(ValueError):
            dcf([D(10)] * 5, D("10.25"), D(".04"), D(".04"), D(5), D(20), D(0), D(10))

    def test_complete_score_and_coverage(self):
        result = score_components({name: D(70) for name in SCORE_WEIGHTS})
        self.assertEqual(result["score"], D(70))
        self.assertEqual(result["coverage"], 100)
        self.assertTrue(result["ranking_eligible"])

    def test_missing_dcf_suppresses_score(self):
        components = {name: D(70) for name in SCORE_WEIGHTS}
        components["dcf_margin"] = None
        result = score_components(components)
        self.assertIsNone(result["score"])
        self.assertFalse(result["ranking_eligible"])

    def test_relative_pe_uses_confirmed_peer_median(self):
        peers = [{"price": D(price), "eps": D(2)} for price in (10, 20, 30, 40, 50)]
        result = relative_pe(D(3), peers)
        self.assertEqual(result["peer_median_pe"], D(15))
        self.assertEqual(result["fair_value"], D(45))
        self.assertEqual(result["peer_count"], 5)

    def test_relative_pe_abstains_with_too_few_peers(self):
        with self.assertRaises(ValueError):
            relative_pe(D(3), [{"price": D(20), "eps": D(2)}] * 4)


if __name__ == "__main__":
    unittest.main()
