# Machine learning and continuous improvement | Proposed (P)

**V** The [analytics dependencies](../../analytics/requirements.txt) and [engine](../../analytics/engine.py) implement deterministic calculations. Research scores and explanation labels are not probabilities. No model training, registry or drift service exists.

## P | Prediction target and data pipeline

Predict the probability of positive net return conditional on a filled, approved long entry under a fixed strategy, holding horizon and cost policy. Report fill probability and abstention separately. A skipped, rejected or unresolved order is not a loss label. Store matured outcomes and censor incomplete windows. Record every decision including abstentions so that selection bias can be measured. A calibrated probability is not expected profit.

- Build a point-in-time feature manifest with dataset hash, code revision, source rights, identifiers, economic dates, known-at times, transformations, units and null policy. Preserve membership transitions, amendments, corporate actions and delistings.
- Validate duplicate revisions, missing values, unit consistency and event ordering. Quarantine suspect data. Fit imputation, scaling, feature selection and thresholds only inside training folds. Retain the exact feature vector or its reproducible reference.
- Begin with lagged returns, trend, realized volatility, liquidity, spread, benchmark regime and dated fundamentals. Add news only with publication/receipt evidence and licensing. Keep labels and cost inputs versioned separately from features.
- Split by market session across all securities, never random rows. Train only on matured labels. Purge intersecting label windows, add a predeclared embargo and use chronological walk-forward testing. Hold out a separate calibration interval and a final unexamined test window. Verify that later data cannot change earlier predictions. [Time-series splits](https://scikit-learn.org/stable/modules/generated/sklearn.model_selection.TimeSeriesSplit.html)

## P | Model selection and evaluation

Compare a constant base rate, the deterministic strategy and regularized logistic regression first. Train a random forest and then XGBoost and LightGBM only where sample size supports meaningful validation. Compare on identical folds, execution assumptions and data. Prefer the simpler model when uncertainty overlaps. Consider PyTorch only if an independently reproduced improvement warrants the additional complexity. Use CPU training initially. Optuna is optional after a registered trial budget, search bounds and stopping rules. Never tune on final holdout results.

Use disjoint calibration data for sigmoid or isotonic calibration, subject to sample support. Evaluate Brier score, log loss, calibration by bucket, discriminatory power, coverage, abstention, realized net expectancy, drawdown, cost sensitivity and confidence intervals by regime. Compare both false positives and missed opportunities. Require meaningful support for each released regime. [Calibration guidance](https://scikit-learn.org/stable/modules/calibration.html)

## P | Registry and controlled learning

Record candidate ID, artifact digest, training code, dataset and fold IDs, feature and label versions, library locks, seed, hyperparameters, evaluation report, reviewer and approved scope. Sign and verify artifacts before deployment. An isolated training identity cannot edit production configuration. Persist prediction time, model version, probability, input digest and outcome linkage for each inference.

1. Monitor input freshness, missingness, distribution shifts, output drift, calibration and realized performance after labels mature. Compare like-for-like cohorts by regime, version, costs and fill conditions.
2. Investigate recurring losses, execution errors, stale features and regime failures. Record hypotheses separately from production decisions. Drift or degraded service triggers abstention or an approved halt.
3. Train challengers offline. Compare against the frozen champion on the same data and a fresh untouched interval. Run shadow and paper validation with no production authority.
4. Require independent review, approved out-of-sample criteria, stressed-cost and loss-limit checks, intact evidence and successful paper operation. Promote only by changing an approved registry pointer. Preserve prior artifacts and execution versions.
5. Rehearse rollback to a previously approved compatible champion. If compatibility, policy or data validity fails, suspend new entries. Never switch automatically to a new strategy.

**R** No empirical results or thresholds are claimed. Agree sample minimum, benchmark, calibration tolerances, effect size, paper duration, drift alert rules and rollback authority before training. Future models and strategies require revalidation after material changes.
