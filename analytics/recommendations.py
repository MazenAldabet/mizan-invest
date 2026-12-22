"""Deterministic long-only daily research signals and simulated outcomes."""
from datetime import date
from decimal import Decimal, localcontext
from statistics import median, stdev

D = Decimal
VERSION = 'recommendation-v1'
HORIZONS = {'short': 20, 'long': 252}
COST = D('0.0015')


def clamp(value, low=D(0), high=D(100)):
    return max(low, min(high, value))


def observations(bars):
    """Normalize raw closes using reported splits and cash dividends."""
    result = []
    for bar in bars:
        day = date.fromisoformat(bar['date'])
        close, split, dividend = (D(str(bar[k])) for k in ('close', 'split', 'dividend'))
        volume = int(bar['volume'])
        if (
            not all(x.is_finite() for x in (close, split, dividend))
            or close <= 0 or split <= 0 or dividend < 0 or volume < 0
        ):
            raise ValueError('Invalid observation')
        if result and not 0 < (day - result[-1][0]).days <= 7:
            raise ValueError('Missing or duplicate sessions')
        if split != 1 and dividend != 0:
            raise ValueError('Simultaneous split and dividend require verified convention')
        nav = D(1)
        if result:
            nav = result[-1][5] * (close + dividend) * split / result[-1][1]
        result.append((day, close, split, dividend, volume, nav))
    return result


def calculate(bars, fair_value=None, fundamentals=None):
    with localcontext() as ctx:
        ctx.prec = 34
        rows = observations(bars)
        if len(rows) < 121:
            return {'method': VERSION, 'signals': [], 'reason': 'insufficient_price_history'}
        nav = [row[5] for row in rows]
        returns = [b / a - 1 for a, b in zip(nav, nav[1:])]
        vol = stdev(returns[-120:]) * D(252).sqrt()
        peak, drawdown = nav[0], D(0)
        for price in nav:
            peak = max(peak, price)
            drawdown = min(drawdown, price / peak - 1)
        liquidity = median([row[1] * row[4] for row in rows[-20:]])
        mom20 = nav[-1] / nav[-21] - 1
        mom60 = nav[-1] / nav[-61] - 1
        trend = nav[-1] / (sum(nav[-60:]) / 60) - 1
        stability = clamp(100 - vol * 150)
        if vol > D('.4') or drawdown < D('-.35'):
            risk = 'high'
        elif vol > D('.25') or drawdown < D('-.2'):
            risk = 'moderate'
        else:
            risk = 'lower'
        signals = []
        common = {
            'volatility': vol, 'drawdown': drawdown, 'liquidity': liquidity,
            'risk': risk, 'momentum20': mom20, 'momentum60': mom60, 'trend60': trend,
        }

        def emit(strategy, components, metrics, eligible):
            score = sum(value * D(weight) / 100 for value, weight in components.values())
            daily_volatility = vol / D(252).sqrt()
            if strategy == 'short':
                stop = clamp(daily_volatility * 3, D('.03'), D('.12'))
            else:
                stop = clamp(daily_volatility * 8, D('.08'), D('.25'))
            allocation = min(D('.05'), D('.01') / stop)
            signals.append({
                'strategy': strategy,
                'score': score,
                'qualifies': bool(eligible and score >= 65 and risk != 'high' and liquidity >= 1000000),
                'components': {
                    key: {'score': value, 'weight': weight}
                    for key, (value, weight) in components.items()
                },
                'metrics': {**common, **metrics},
                'stop_distance': stop,
                'max_allocation': allocation,
                'horizon': HORIZONS[strategy],
            })

        emit('short', {
            'momentum20': (clamp(50 + mom20 * 250), 35),
            'momentum60': (clamp(50 + mom60 * 150), 25),
            'trend60': (clamp(50 + trend * 300), 20),
            'stability': (stability, 20),
        }, {}, mom20 > 0 and mom60 > 0 and trend > 0)
        if fair_value is not None and fundamentals is not None and len(rows) >= 253:
            value = D(str(fair_value))
            revenue, operating, cash_flow, capex, assets, liabilities = (
                D(str(fundamentals[k]))
                for k in ('revenue', 'operating_income', 'operating_cash_flow', 'capex', 'assets', 'liabilities')
            )
            if value > 0 and revenue > 0 and assets > 0 and capex >= 0 and liabilities >= 0:
                margin = (value - rows[-1][1]) / value
                operating_margin = operating / revenue
                fcf_margin = (cash_flow - capex) / revenue
                leverage = liabilities / assets
                emit('long', {
                    'value': (clamp(50 + margin * 100), 40),
                    'operating_margin': (clamp(50 + operating_margin * 200), 20),
                    'fcf_margin': (clamp(50 + fcf_margin * 200), 15),
                    'balance_sheet': (clamp(100 - leverage * 100), 15),
                    'stability': (stability, 10),
                }, {
                    'fair_value': value,
                    'margin_of_safety': margin,
                    'operating_margin': operating_margin,
                    'fcf_margin': fcf_margin,
                    'liabilities_to_assets': leverage,
                }, margin >= D('.15') and operating > 0 and cash_flow > capex)
        return {'method': VERSION, 'signals': signals, 'reason': None}


def simulate(bars, strategy, stop_distance):
    """Enter next observed close; a closing stop triggers exit next close."""
    with localcontext() as ctx:
        ctx.prec = 34
        rows = observations(bars)
        if not rows:
            return {'status': 'pending', 'method': VERSION}
        stop = D(str(stop_distance))
        if strategy not in HORIZONS or not D(0) < stop < D(1):
            raise ValueError('Invalid simulation parameters')
        peak, drawdown = D(1), D(0)
        triggered = False
        exit_index = None
        reason = None
        for i, row in enumerate(rows[1:], 1):
            nav = row[5]
            peak = max(peak, nav)
            drawdown = min(drawdown, nav / peak - 1)
            if triggered or i >= HORIZONS[strategy]:
                exit_index, reason = i, 'stop' if triggered else 'horizon'
                break
            triggered = nav <= 1 - stop
        end = rows[exit_index] if exit_index is not None else rows[-1]
        gross = end[5] - 1
        net = end[5] * (1 - COST) / (1 + COST) - 1
        return {
            'method': VERSION,
            'status': 'completed' if exit_index is not None else 'open',
            'entry_date': str(rows[0][0]),
            'entry_price': rows[0][1],
            'mark_date': str(end[0]),
            'mark_price': end[1],
            'sessions': exit_index if exit_index is not None else len(rows) - 1,
            'gross_return': gross,
            'net_return': net,
            'max_drawdown': drawdown,
            'exit_reason': reason,
        }
