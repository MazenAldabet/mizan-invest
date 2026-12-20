import unittest
from decimal import Decimal as D

from engine import dcf, evaluate_sharia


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


if __name__ == "__main__":
    unittest.main()
