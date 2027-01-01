#!/usr/bin/env python3
"""
Engine Machine Learning Deret Waktu Nyata (scikit-learn)
Sistem Prediksi Kasus Cybercrime: Linear Regression (OLS) & Random Forest Regressor
Mematuhi aturan ketat anti-leakage:
  - Split kronologis (default 70% awal TRAIN, 30% akhir TEST) tanpa random shuffle
  - Imputer & StandardScaler hanya di-fit pada TRAIN
  - Lag (1,2,3,6,12) & Rolling (3,6,12) memakai shift(1)
  - Tidak memakai Status_Kasus atau fitur pasca-laporan
  - R^2 TEST boleh bernilai negatif; MAPE -> null jika ada aktual = 0; pred_raw & pred_clipped disimpan
"""

import calendar
import json
import math
import os
import pickle
import sys
from pathlib import Path
import numpy as np
import pandas as pd
from sklearn.ensemble import RandomForestRegressor
from sklearn.impute import SimpleImputer
from sklearn.linear_model import LinearRegression
from sklearn.metrics import mean_absolute_error, mean_squared_error
from sklearn.model_selection import TimeSeriesSplit
from sklearn.preprocessing import StandardScaler


def compute_smape(y_true, y_pred):
    y_true = np.asarray(y_true, dtype=float)
    y_pred = np.asarray(y_pred, dtype=float)
    denom = (np.abs(y_true) + np.abs(y_pred)) / 2.0
    vals = np.divide(np.abs(y_pred - y_true), denom, out=np.zeros_like(denom, dtype=float), where=denom > 0) * 100.0
    return float(np.mean(vals)) if len(vals) > 0 else 0.0


def compute_mape(y_true, y_pred):
    y_true = np.asarray(y_true, dtype=float)
    y_pred = np.asarray(y_pred, dtype=float)
    if np.any(y_true == 0):
        return None, "Aktual mengandung nilai 0 sehingga MAPE tidak terdefinisi (N/A); gunakan sMAPE."
    vals = np.abs((y_true - y_pred) / y_true) * 100.0
    return float(np.mean(vals)), None


def compute_r2(y_true, y_pred):
    y_true = np.asarray(y_true, dtype=float)
    y_pred = np.asarray(y_pred, dtype=float)
    ss_res = float(np.sum((y_true - y_pred) ** 2))
    ss_tot = float(np.sum((y_true - np.mean(y_true)) ** 2))
    if ss_tot <= 1e-12:
        return None
    # R^2 boleh bernilai negatif pada TEST, tidak boleh di-clamp ke 0
    return float(1.0 - (ss_res / ss_tot))


def parse_int_list(raw, default_vals):
    if isinstance(raw, list):
        vals = [int(x) for x in raw if str(x).strip().isdigit()]
        return vals or default_vals
    vals = []
    for part in str(raw or "").split(","):
        p = part.strip()
        if p.isdigit():
            vals.append(int(p))
    return vals or default_vals


def build_supervised_dataframe(series_rows, lag_params=None, rolling_params=None, n_context_lag=3):
    lags = sorted(set(parse_int_list(lag_params, [1, 2, 3])))
    rolls = sorted(set(parse_int_list(rolling_params, [3])))

    df = pd.DataFrame(series_rows)
    if df.empty:
        raise ValueError("Deret waktu sumber kosong.")

    df["ym"] = df["ym"].astype(str)
    df = df.sort_values("ym").reset_index(drop=True)
    df["target"] = pd.to_numeric(df["target"], errors="coerce").fillna(0.0)
    if "event_flag" not in df.columns:
        df["event_flag"] = 0.0
    df["event_flag"] = pd.to_numeric(df["event_flag"], errors="coerce").fillna(0.0)
    if "has_gap" not in df.columns:
        df["has_gap"] = 0
    df["has_gap"] = pd.to_numeric(df["has_gap"], errors="coerce").fillna(0).astype(int)

    df["tren_indeks"] = np.arange(1, len(df) + 1, dtype=float)
    df["target_diff"] = df["target"] - df["target"].shift(1)

    # Ekstrak bulan dari ym ("YYYY-MM" atau "YYYY-MM-DD" atau "YYYY-Wnn")
    months = []
    for ym_str in df["ym"]:
        parts = ym_str.replace("W", "").split("-")
        try:
            m_val = int(parts[1]) if len(parts) > 1 else 1
        except Exception:
            m_val = 1
        months.append(m_val)
    month_arr = np.asarray(months, dtype=float)
    df["bulan_sin"] = np.sin(2.0 * np.pi * month_arr / 12.0)
    df["bulan_cos"] = np.cos(2.0 * np.pi * month_arr / 12.0)

    feature_cols = ["tren_indeks", "bulan_sin", "bulan_cos", "event_flag"]

    # Sesuaikan lag maksimal agar cukup baris supervised
    max_lag_allowed = max(1, len(df) - 8)
    effective_lags = [l for l in lags if l <= max_lag_allowed] or [1]
    effective_rolls = [r for r in rolls if r <= max_lag_allowed] or [min(3, max_lag_allowed)]

    for l in effective_lags:
        col = f"lag_{l}"
        df[col] = df["target"].shift(l)
        feature_cols.append(col)

    # Rolling wajib memakai shift(1) agar tidak membocorkan target periode berjalan!
    shifted_target = df["target"].shift(1)
    for w in effective_rolls:
        col = f"rolling_mean_{w}_shift"
        df[col] = shifted_target.rolling(window=w, min_periods=1).mean()
        feature_cols.append(col)

    trim_start = min(max(int(n_context_lag), max(effective_lags)), max(1, len(df) - 6))
    sup = df.iloc[trim_start:].copy().reset_index(drop=True)
    # Keluarkan periode bercelah dari target bila ada flag has_gap == 1
    if "has_gap" in sup.columns and (sup["has_gap"] == 0).sum() >= 8:
        sup = sup[sup["has_gap"] == 0].copy().reset_index(drop=True)
    return df, sup, feature_cols, effective_lags, effective_rolls


def build_single_step_features(history_vals, step_index, month_num, event_flag, feature_cols):
    feats = {
        "tren_indeks": float(step_index),
        "bulan_sin": float(math.sin(2.0 * math.pi * month_num / 12.0)),
        "bulan_cos": float(math.cos(2.0 * math.pi * month_num / 12.0)),
        "event_flag": float(event_flag),
    }
    n_hist = len(history_vals)
    for col in feature_cols:
        if col.startswith("lag_"):
            l = int(col.split("_")[1])
            feats[col] = float(history_vals[-l]) if n_hist >= l else float(np.mean(history_vals))
        elif col.startswith("rolling_mean_") and col.endswith("_shift"):
            w = int(col.split("_")[2])
            tail = history_vals[-w:] if n_hist >= 1 else [0.0]
            feats[col] = float(np.mean(tail))
    return [feats[c] for c in feature_cols]


def cmd_eda(payload):
    rows = payload.get("series", [])
    df = pd.DataFrame(rows)
    if df.empty:
        return {"ok": False, "error": "Data deret waktu kosong untuk EDA."}
    vals = pd.to_numeric(df["target"], errors="coerce").fillna(0.0).values
    s = pd.Series(vals)
    ma3 = s.rolling(window=3, min_periods=1).mean().round(1).tolist()

    mean_v = float(np.mean(vals))
    std_v = float(np.std(vals, ddof=0))
    var_v = float(np.var(vals, ddof=0))

    acf = []
    n = len(vals)
    for lag in range(1, 13):
        if n <= lag or var_v <= 1e-12:
            acf.append(0.0)
        else:
            num = float(np.sum((vals[lag:] - mean_v) * (vals[:-lag] - mean_v)))
            den = float(np.sum((vals - mean_v) ** 2))
            acf.append(round(num / den, 2) if den > 1e-12 else 0.0)

    # Uji stasioneritas berbasis regresi beda pertama Delta y_t = alpha + gamma * y_{t-1} (DF-style OLS t-stat)
    adf_stat = None
    adf_note = "Data terlalu pendek untuk uji beda pertama."
    if n >= 6:
        dy = np.diff(vals)
        y_lag = vals[:-1]
        X_df = np.column_stack([np.ones_like(y_lag), y_lag])
        try:
            beta, _, _, _ = np.linalg.lstsq(X_df, dy, rcond=None)
            resid = dy - X_df @ beta
            s2 = float(np.sum(resid ** 2)) / max(1, len(dy) - 2)
            cov = s2 * np.linalg.pinv(X_df.T @ X_df)
            se_gamma = math.sqrt(max(1e-12, cov[1, 1]))
            adf_stat = round(float(beta[1] / se_gamma), 2)
            is_stat = adf_stat < -2.86
            adf_note = (
                f"Statistik t Dickey-Fuller={adf_stat} ("
                + ("cenderung stasioner < -2,86" if is_stat else "belum stasioner >= -2,86; fitur tren & lag membantu menangkap pola")
                + ")"
            )
        except Exception:
            adf_stat = None

    return {
        "ok": True,
        "mean": round(mean_v, 1),
        "median": round(float(np.median(vals)), 1),
        "std_dev": round(std_v, 1),
        "min": round(float(np.min(vals)), 1),
        "max": round(float(np.max(vals)), 1),
        "q1": round(float(np.percentile(vals, 25)), 1),
        "q3": round(float(np.percentile(vals, 75)), 1),
        "ma3": ma3,
        "acf": acf,
        "adf_stat": adf_stat,
        "adf_note": adf_note,
    }


def cmd_train(payload):
    series = payload.get("series", [])
    n_context_lag = int(payload.get("n_context_lag", 3))
    train_ratio = float(payload.get("train_pct", 70)) / 100.0
    algoritma = str(payload.get("algoritma", "Random Forest Regressor"))
    diff_mode = bool(payload.get("diff_mode", False))
    seed = int(payload.get("seed", 42))
    artifact_path = str(payload.get("artifact_path"))

    full_df, sup_df, feature_cols, eff_lags, eff_rolls = build_supervised_dataframe(
        series,
        payload.get("lag_params"),
        payload.get("rolling_params"),
        n_context_lag=n_context_lag,
    )

    n_sup = len(sup_df)
    n_train = max(4, min(n_sup - 2, int(math.floor(n_sup * train_ratio))))
    n_test = n_sup - n_train
    if n_test < 1:
        raise ValueError("Jumlah observasi TEST hasil split harus >= 1.")

    train_df = sup_df.iloc[:n_train].copy()
    test_df = sup_df.iloc[n_train:].copy()

    # Preprocessing HANYA di-fit pada TRAIN
    X_train_raw = train_df[feature_cols].values
    y_train_level = train_df["target"].values
    y_train_prev = (train_df["target"] - train_df["target_diff"]).values
    y_train = train_df["target_diff"].values if diff_mode else y_train_level

    imputer = SimpleImputer(strategy="median")
    X_train_imp = imputer.fit_transform(X_train_raw)
    scaler = StandardScaler()
    X_train_scaled = scaler.fit_transform(X_train_imp)

    is_lr = "linear" in algoritma.lower()

    # TimeSeriesSplit internal di TRAIN saja (anti-leakage)
    cv_splits = min(5, max(2, n_train // 3))
    tscv = TimeSeriesSplit(n_splits=cv_splits)
    cv_smapes = []

    if is_lr:
        for tr_idx, val_idx in tscv.split(X_train_scaled):
            m_cv = LinearRegression()
            m_cv.fit(X_train_scaled[tr_idx], y_train[tr_idx])
            raw_cv = m_cv.predict(X_train_scaled[val_idx])
            p_cv = np.maximum(0.0, y_train_prev[val_idx] + raw_cv) if diff_mode else np.maximum(0.0, raw_cv)
            cv_smapes.append(compute_smape(y_train_level[val_idx], p_cv))

        model = LinearRegression()
        model.fit(X_train_scaled, y_train)
        params_used = "LinearRegression(fit_intercept=True), StandardScaler(fit_train_only=True)" + (" [Target: Diff]" if diff_mode else "")
    else:
        n_est_raw = str(payload.get("n_estimators", "300"))
        n_est = int(n_est_raw) if n_est_raw.isdigit() else 300
        md_raw = str(payload.get("max_depth", "10"))
        max_depth = int(md_raw) if md_raw.isdigit() else None
        mss_raw = str(payload.get("min_samples_split", "2"))
        min_samples_split = int(mss_raw) if mss_raw.isdigit() else 2
        msl_raw = str(payload.get("min_samples_leaf", "1"))
        min_samples_leaf = int(msl_raw) if msl_raw.isdigit() else 1
        mf_raw = str(payload.get("max_features", "sqrt"))
        max_features = mf_raw if mf_raw in ("sqrt", "log2") else 1.0

        for tr_idx, val_idx in tscv.split(X_train_scaled):
            m_cv = RandomForestRegressor(
                n_estimators=n_est,
                max_depth=max_depth,
                min_samples_split=min_samples_split,
                min_samples_leaf=min_samples_leaf,
                max_features=max_features,
                random_state=seed,
                n_jobs=1,
            )
            m_cv.fit(X_train_scaled[tr_idx], y_train[tr_idx])
            raw_cv = m_cv.predict(X_train_scaled[val_idx])
            p_cv = np.maximum(0.0, y_train_prev[val_idx] + raw_cv) if diff_mode else np.maximum(0.0, raw_cv)
            cv_smapes.append(compute_smape(y_train_level[val_idx], p_cv))

        model = RandomForestRegressor(
            n_estimators=n_est,
            max_depth=max_depth,
            min_samples_split=min_samples_split,
            min_samples_leaf=min_samples_leaf,
            max_features=max_features,
            bootstrap=True,
            random_state=seed,
            n_jobs=1,
        )
        model.fit(X_train_scaled, y_train)
        params_used = (
            f"n_estimators={n_est}, max_depth={max_depth or 'None'}, "
            f"min_samples_split={min_samples_split}, min_samples_leaf={min_samples_leaf}, "
            f"max_features={max_features}, bootstrap=True, random_state={seed}"
            + (" [Target: Selisih/Diff]" if diff_mode else "")
        )

    y_train_pred_raw = model.predict(X_train_scaled)
    y_train_pred_level = (y_train_prev + y_train_pred_raw) if diff_mode else y_train_pred_raw
    y_train_pred_clipped = np.maximum(0.0, y_train_pred_level)

    train_mae = float(mean_absolute_error(y_train_level, y_train_pred_clipped))
    train_rmse = float(math.sqrt(mean_squared_error(y_train_level, y_train_pred_clipped)))
    train_smape = compute_smape(y_train_level, y_train_pred_clipped)
    train_r2 = compute_r2(y_train_level, y_train_pred_clipped)
    residuals_train = y_train_level - y_train_pred_clipped
    train_residual_std = float(np.std(residuals_train, ddof=1)) if len(residuals_train) > 1 else max(1.0, train_rmse)

    # Diagnostik model pada subset TRAIN saja
    lr_diagnostics = {}
    feature_importances = []
    if is_lr:
        coefs = {col: round(float(c), 4) for col, c in zip(feature_cols, model.coef_)}
        # Durbin-Watson pada residual TRAIN
        dw_num = float(np.sum(np.diff(residuals_train) ** 2)) if len(residuals_train) > 1 else 0.0
        dw_den = float(np.sum(residuals_train ** 2)) if len(residuals_train) > 0 else 1.0
        dw = round(dw_num / dw_den, 2) if dw_den > 1e-12 else 2.0
        lr_diagnostics = {
            "intercept": round(float(model.intercept_), 4),
            "coefficients": coefs,
            "durbin_watson": dw,
            "cv_smape_mean": round(float(np.mean(cv_smapes)), 2) if cv_smapes else None,
        }
    else:
        total_imp = float(np.sum(model.feature_importances_)) or 1.0
        pairs = sorted(zip(feature_cols, model.feature_importances_), key=lambda x: x[1], reverse=True)
        for col, imp in pairs[:6]:
            feature_importances.append({"fitur": col, "imp": round(float(imp / total_imp * 100.0), 1)})

    os.makedirs(os.path.dirname(artifact_path), exist_ok=True)
    bundle = {
        "algoritma": "Linear Regression" if is_lr else "Random Forest Regressor",
        "diff_mode": diff_mode,
        "model": model,
        "imputer": imputer,
        "scaler": scaler,
        "feature_cols": feature_cols,
        "full_df": full_df.to_dict(orient="records"),
        "train_df": train_df.to_dict(orient="records"),
        "test_df": test_df.to_dict(orient="records"),
        "train_residual_std": train_residual_std,
        "train_metrics": {
            "mae": round(train_mae, 2),
            "rmse": round(train_rmse, 2),
            "smape": round(train_smape, 2),
            "r2": round(train_r2, 4) if train_r2 is not None else None,
            "cv_smape_mean": round(float(np.mean(cv_smapes)), 2) if cv_smapes else None,
            "n_train": int(n_train),
            "n_test": int(n_test),
        },
        "seed": seed,
    }
    with open(artifact_path, "wb") as f:
        pickle.dump(bundle, f)

    import sklearn
    return {
        "ok": True,
        "algoritma": bundle["algoritma"],
        "diff_mode": diff_mode,
        "library_version": f"Python {sys.version.split()[0]} / scikit-learn {sklearn.__version__}",
        "artifact_path": artifact_path,
        "feature_columns": feature_cols,
        "effective_lags": eff_lags,
        "effective_rolls": eff_rolls,
        "params_used": params_used,
        "n_train": int(n_train),
        "n_test": int(n_test),
        "train_start": str(train_df["ym"].iloc[0]),
        "train_end": str(train_df["ym"].iloc[-1]),
        "test_start": str(test_df["ym"].iloc[0]),
        "test_end": str(test_df["ym"].iloc[-1]),
        "train_mae": round(train_mae, 2),
        "train_rmse": round(train_rmse, 2),
        "train_smape": round(train_smape, 2),
        "train_r2": round(train_r2, 3) if train_r2 is not None else None,
        "cv_smape_mean": round(float(np.mean(cv_smapes)), 2) if cv_smapes else None,
        "lr_diagnostics": lr_diagnostics,
        "feature_importances": feature_importances,
    }


def cmd_evaluate_test(payload):
    artifact_path = str(payload.get("artifact_path"))
    mode = str(payload.get("mode", "walk-forward")).lower()
    if not os.path.exists(artifact_path):
        raise FileNotFoundError(f"Artefak model terlatih tidak ditemukan: {artifact_path}")

    with open(artifact_path, "rb") as f:
        bundle = pickle.load(f)

    model = bundle["model"]
    diff_mode = bool(bundle.get("diff_mode", False))
    imputer = bundle["imputer"]
    scaler = bundle["scaler"]
    feature_cols = bundle["feature_cols"]
    full_df = pd.DataFrame(bundle["full_df"])
    train_df = pd.DataFrame(bundle["train_df"])
    test_df = pd.DataFrame(bundle["test_df"])
    train_metrics = bundle["train_metrics"]

    # History target hingga akhir TRAIN saja sebelum masuk evaluasi out-of-sample TEST
    train_end_ym = str(train_df["ym"].iloc[-1])
    hist_until_train = full_df[full_df["ym"] <= train_end_ym]["target"].astype(float).tolist()
    last_train_idx = int(full_df[full_df["ym"] <= train_end_ym]["tren_indeks"].iloc[-1])

    rows = []
    actuals = []
    preds_clipped = []

    if mode == "one-step-ahead":
        # Setiap titik TEST memakai fitur lag aktual yang benar-benar tersedia sebelum periode t (1-step horizon)
        X_test_imp = imputer.transform(test_df[feature_cols].values)
        X_test_scaled = scaler.transform(X_test_imp)
        y_pred_raw_arr = model.predict(X_test_scaled)
        prev_vals = (test_df["target"] - test_df["target_diff"]).values if "target_diff" in test_df.columns else test_df["target"].values
        for idx, row in test_df.iterrows():
            act = int(round(float(row["target"])))
            raw_val = float(y_pred_raw_arr[idx])
            raw_p = round((float(prev_vals[idx]) + raw_val) if diff_mode else raw_val, 2)
            clipped_p = max(0, int(round(raw_p)))
            actuals.append(act)
            preds_clipped.append(clipped_p)
            err = clipped_p - act
            abs_err = abs(err)
            sq_err = err * err
            denom = (abs(act) + abs(clipped_p)) / 2.0
            smape_row = round((abs_err / denom) * 100.0, 2) if denom > 0 else 0.0
            rows.append({
                "periode": str(row["ym"]),
                "aktual": act,
                "pred_raw": raw_p,
                "pred_clipped": clipped_p,
                "clipped_zero": raw_p < 0.0,
                "error": err,
                "abs_error": abs_err,
                "sq_error": sq_err,
                "smape_row": smape_row,
            })
    else:
        # Walk-forward rekursif: prediksi period t diumpankan menjadi lag untuk period t+1 pada set TEST
        rolling_hist = list(hist_until_train)
        for step_offset, (_, row) in enumerate(test_df.iterrows(), start=1):
            ym_str = str(row["ym"])
            parts = ym_str.replace("W", "").split("-")
            m_val = int(parts[1]) if len(parts) > 1 and parts[1].isdigit() else 1
            vec = build_single_step_features(
                rolling_hist,
                last_train_idx + step_offset,
                m_val,
                float(row.get("event_flag", 0.0)),
                feature_cols,
            )
            X_step = scaler.transform(imputer.transform([vec]))
            raw_val = float(model.predict(X_step)[0])
            raw_p = round((rolling_hist[-1] + raw_val) if diff_mode else raw_val, 2)
            clipped_p = max(0, int(round(raw_p)))
            rolling_hist.append(float(clipped_p))

            act = int(round(float(row["target"])))
            actuals.append(act)
            preds_clipped.append(clipped_p)
            err = clipped_p - act
            abs_err = abs(err)
            sq_err = err * err
            denom = (abs(act) + abs(clipped_p)) / 2.0
            smape_row = round((abs_err / denom) * 100.0, 2) if denom > 0 else 0.0
            rows.append({
                "periode": ym_str,
                "aktual": act,
                "pred_raw": raw_p,
                "pred_clipped": clipped_p,
                "clipped_zero": raw_p < 0.0,
                "error": err,
                "abs_error": abs_err,
                "sq_error": sq_err,
                "smape_row": smape_row,
            })

    y_act_arr = np.asarray(actuals, dtype=float)
    y_pred_arr = np.asarray(preds_clipped, dtype=float)
    test_mae = float(mean_absolute_error(y_act_arr, y_pred_arr))
    test_rmse = float(math.sqrt(mean_squared_error(y_act_arr, y_pred_arr)))
    test_smape = compute_smape(y_act_arr, y_pred_arr)
    test_mape, mape_note = compute_mape(y_act_arr, y_pred_arr)
    test_r2 = compute_r2(y_act_arr, y_pred_arr)

    mean_act = float(np.mean(y_act_arr)) if len(y_act_arr) > 0 else 0.0
    mean_err = float(np.mean(y_pred_arr - y_act_arr)) if len(y_act_arr) > 0 else 0.0
    bias_pct = round((mean_err / mean_act) * 100.0, 1) if mean_act > 1e-12 else 0.0

    gap = round(test_smape - float(train_metrics["smape"]), 2)
    overfit_lvl = "Rendah" if abs(gap) <= 3.0 else ("Sedang" if abs(gap) <= 6.0 else "Tinggi")

    # Baseline Pembanding nyata pada slice TEST yang persis sama
    naive_preds = []
    ma3_preds = []
    hist_for_base = list(hist_until_train)
    for act in actuals:
        naive_p = max(0.0, hist_for_base[-1])
        ma3_p = max(0.0, float(np.mean(hist_for_base[-3:])))
        naive_preds.append(naive_p)
        ma3_preds.append(ma3_p)
        hist_for_base.append(float(act))

    naive_mae = round(float(mean_absolute_error(y_act_arr, naive_preds)), 2)
    naive_rmse = round(float(math.sqrt(mean_squared_error(y_act_arr, naive_preds))), 2)
    naive_smape = round(compute_smape(y_act_arr, naive_preds), 2)
    beats_baseline = bool(test_smape <= naive_smape)
    mode_note = (
        "Uji satu langkah ke depan (one-step-ahead) memakai lag aktual periode sebelumnya sehingga tidak mewakili akurasi prediksi jauh ke depan."
        if mode == "one-step-ahead"
        else "Uji walk-forward rekursif mengumpankan prediksi sebelumnya ke langkah berikutnya untuk mensimulasikan horizon multi-langkah."
    )

    return {
        "ok": True,
        "mode": mode,
        "mode_note": mode_note,
        "diff_mode": diff_mode,
        "test_mae": round(test_mae, 2),
        "test_rmse": round(test_rmse, 2),
        "test_smape": round(test_smape, 2),
        "test_mape": round(test_mape, 2) if test_mape is not None else None,
        "mape_note": mape_note,
        "test_r2": round(test_r2, 3) if test_r2 is not None else None,
        "test_bias": f"{'+' if bias_pct >= 0 else ''}{bias_pct}%",
        "gap_smape": f"{'+' if gap >= 0 else ''}{gap}%",
        "overfitting_level": overfit_lvl,
        "beats_baseline": beats_baseline,
        "rows": rows,
        "baselines": {
            "naive_mae": naive_mae,
            "naive_rmse": naive_rmse,
            "naive_smape": naive_smape,
            "naive_r2": round(float(compute_r2(y_act_arr, naive_preds) or 0.0), 3),
            "ma3_mae": round(float(mean_absolute_error(y_act_arr, ma3_preds)), 2),
            "ma3_rmse": round(float(math.sqrt(mean_squared_error(y_act_arr, ma3_preds))), 2),
            "ma3_smape": round(compute_smape(y_act_arr, ma3_preds), 2),
            "ma3_r2": round(float(compute_r2(y_act_arr, ma3_preds) or 0.0), 3),
        },
    }


def cmd_forecast(payload):
    horizon = int(payload.get("horizon", 3))
    granularitas = str(payload.get("granularitas", "Bulanan"))
    rf_path = payload.get("rf_artifact_path")
    lr_path = payload.get("lr_artifact_path")
    period_labels = payload.get("period_labels", [])
    event_flags = payload.get("event_flags", [])

    def roll_forecast(artifact_path):
        with open(artifact_path, "rb") as f:
            bundle = pickle.load(f)
        model = bundle["model"]
        diff_mode = bool(bundle.get("diff_mode", False))
        imputer = bundle["imputer"]
        scaler = bundle["scaler"]
        feature_cols = bundle["feature_cols"]
        full_df = pd.DataFrame(bundle["full_df"])
        resid_std = float(bundle.get("train_residual_std", 50.0))

        hist = full_df["target"].astype(float).tolist()
        last_idx = int(full_df["tren_indeks"].iloc[-1])
        last_ym = str(full_df["ym"].iloc[-1])
        try:
            last_yr, last_mo = int(last_ym[:4]), int(last_ym[5:7])
        except Exception:
            last_yr, last_mo = 2025, 12

        results = []
        for step in range(1, horizon + 1):
            cur_mo = ((last_mo - 1 + step) % 12) + 1
            ev = float(event_flags[step - 1]) if step - 1 < len(event_flags) else 0.0
            vec = build_single_step_features(hist, last_idx + step, cur_mo, ev, feature_cols)
            X_step = scaler.transform(imputer.transform([vec]))
            raw_val = float(model.predict(X_step)[0])
            raw_p = (hist[-1] + raw_val) if diff_mode else raw_val
            clipped_p = max(0, int(round(raw_p)))
            hist.append(float(clipped_p))

            # Interval ketidakpastian empiris 95% melebar seiring akar horizon langkah rekursif
            margin = 1.96 * resid_std * math.sqrt(step)
            results.append({
                "raw": round(raw_p, 2),
                "clipped": clipped_p,
                "clipped_zero": raw_p < 0.0,
                "bawah": max(0, int(round(clipped_p - margin))),
                "atas": int(round(clipped_p + margin)),
            })
        return results

    if not rf_path or not os.path.exists(str(rf_path)):
        raise FileNotFoundError("Artefak Random Forest tidak ditemukan.")
    rf_out = roll_forecast(str(rf_path))
    lr_out = roll_forecast(str(lr_path)) if lr_path and os.path.exists(str(lr_path)) else rf_out

    indo_m = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"]
    with open(str(rf_path), "rb") as f:
        rf_bundle = pickle.load(f)
    last_ym = str(pd.DataFrame(rf_bundle["full_df"])["ym"].iloc[-1])
    try:
        yr0, mo0 = int(last_ym[:4]), int(last_ym[5:7])
    except Exception:
        yr0, mo0 = 2025, 12

    rows = []
    for i in range(horizon):
        if i < len(period_labels):
            lbl = str(period_labels[i])
        elif granularitas == "Bulanan":
            total_m = (mo0 - 1) + (i + 1)
            yr_i = yr0 + (total_m // 12)
            mo_i = (total_m % 12) + 1
            lbl = f"{indo_m[mo_i - 1]} {yr_i}"
        else:
            unit = "Minggu" if granularitas == "Mingguan" else "Hari"
            lbl = f"Periode +{i + 1} ({unit})"

        rf_p = rf_out[i]
        lr_p = lr_out[i]
        rows.append({
            "periode": lbl,
            "lr": lr_p["clipped"],
            "lr_raw": lr_p["raw"],
            "rf": rf_p["clipped"],
            "rf_raw": rf_p["raw"],
            "bawah": rf_p["bawah"],
            "atas": rf_p["atas"],
            "selisih": abs(lr_p["clipped"] - rf_p["clipped"]),
            "dipotong_nol": bool(rf_p["clipped_zero"] or lr_p["clipped_zero"]),
        })

    return {
        "ok": True,
        "last_actual_ym": last_ym,
        "ci_method": "Empirical Residual 95% CI (±1.96 × σ_train × √horizon); rentang ketidakpastian, bukan jaminan.",
        "rows": rows,
    }


def cmd_projection_scenarios(payload):
    series = payload.get("series", [])
    start_year = int(payload.get("start_year", 2026))
    end_year = int(payload.get("end_year", 2035))
    df = pd.DataFrame(series)
    if df.empty:
        return {"ok": False, "error": "Data tahunan kosong."}

    df["ym"] = df["ym"].astype(str)
    df = df.sort_values("ym").reset_index(drop=True)
    df["target"] = pd.to_numeric(df["target"], errors="coerce").fillna(0.0)
    years_hist = [int(y[:4]) if str(y)[:4].isdigit() else (2023 + i) for i, y in enumerate(df["ym"])]
    vals = df["target"].values
    x_hist = np.asarray(years_hist, dtype=float).reshape(-1, 1)

    lr_model = LinearRegression()
    lr_model.fit(x_hist, vals)
    slope = float(lr_model.coef_[0])
    last_actual = float(vals[-1])

    rows = []
    cur_melambat = last_actual
    delta_melambat = slope
    for yr in range(start_year, end_year + 1):
        tren_val = max(0, int(round(float(lr_model.predict([[float(yr)]])[0]))))
        delta_melambat *= 0.80
        cur_melambat += delta_melambat
        melambat_val = max(0, int(round(cur_melambat)))
        stagnan_val = max(0, int(round(last_actual)))

        if yr == 2026:
            status_lbl = "Hampir Berlalu (Data berakhir 31 Des 2025)"
        elif yr <= 2030:
            status_lbl = "Skenario Jangka Menengah (Bukan Prediksi Teruji)"
        else:
            status_lbl = "Ilustrasi 2031–2035 (Bukan Prediksi Teruji)"

        rows.append({
            "tahun": yr,
            "periode": str(yr),
            "tren_berlanjut": tren_val,
            "melambat": melambat_val,
            "stagnan": stagnan_val,
            "bawah": None,
            "atas": None,
            "uncertainty_validated": False,
            "is_illustration": yr >= 2031,
            "label": status_lbl,
            "horizon_note": status_lbl,
        })

    return {
        "ok": True,
        "historical": [{"tahun": years_hist[i], "aktual": int(round(vals[i]))} for i in range(len(df))],
        "slope_per_year": round(slope, 2),
        "uncertainty_validated": False,
        "note": "Skenario Proyeksi 2026–2035 bukan prediksi teruji ML, tanpa interval kepercayaan, dan tidak dapat diuji dengan data historis 3 tahun saat ini.",
        "rows": rows,
        "scenarios": rows,
    }


def cmd_yearly_analysis(payload):
    series = payload.get("series", [])
    horizon = int(payload.get("horizon", 6))
    start_year = int(payload.get("start_year", 2027))
    df = pd.DataFrame(series)
    if df.empty:
        return {"ok": False, "error": "Data tahunan kosong."}

    df["ym"] = df["ym"].astype(str)
    df = df.sort_values("ym").reset_index(drop=True)
    df["target"] = pd.to_numeric(df["target"], errors="coerce").fillna(0.0)
    n_obs = len(df)
    years_hist = [int(y[:4]) if str(y)[:4].isdigit() else (2023 + i) for i, y in enumerate(df["ym"])]
    vals = df["target"].values

    sufficient = n_obs >= 6
    x_hist = np.asarray(years_hist, dtype=float).reshape(-1, 1)

    lr_model = LinearRegression()
    lr_model.fit(x_hist, vals)
    rf_model = RandomForestRegressor(n_estimators=100, random_state=42, n_jobs=1)
    rf_model.fit(x_hist, vals)

    # Catatan metodologis: jika n_obs < 6, split 70:30 tidak cukup kuat untuk regresi out-of-sample
    if not sufficient:
        n_train = max(1, int(math.floor(n_obs * 0.7)))
        n_test = max(0, n_obs - n_train)
        eval_info = {
            "data_sufficient": False,
            "sufficiency_status": "Tidak Memadai untuk Split 70:30 Kuat",
            "n_total": int(n_obs),
            "n_train": int(n_train),
            "n_test": int(n_test),
            "test_mae": None,
            "test_rmse": None,
            "test_smape": None,
            "test_r2": None,
            "warning": (
                f"Hanya tersedia {n_obs} observasi tahunan ({years_hist[0]}–{years_hist[-1]}). "
                "Model tahunan dihentikan; gunakan Skenario Proyeksi 2026–2035 sebagai ilustrasi."
            ),
        }
    else:
        n_train = max(3, int(math.floor(n_obs * 0.7)))
        n_test = max(1, n_obs - n_train)
        X_tr, y_tr = x_hist[:n_train], vals[:n_train]
        X_te, y_te = x_hist[n_train:], vals[n_train:]
        lr_eval = LinearRegression().fit(X_tr, y_tr)
        p_te = np.maximum(0.0, lr_eval.predict(X_te))
        eval_info = {
            "data_sufficient": True,
            "sufficiency_status": "Memadai",
            "n_total": int(n_obs),
            "n_train": int(n_train),
            "n_test": int(n_test),
            "test_mae": round(float(mean_absolute_error(y_te, p_te)), 2),
            "test_rmse": round(float(math.sqrt(mean_squared_error(y_te, p_te))), 2),
            "test_smape": round(compute_smape(y_te, p_te), 2),
            "test_r2": round(compute_r2(y_te, p_te), 3) if compute_r2(y_te, p_te) is not None else None,
            "warning": "Random Forest tidak secara alami mengekstrapolasi tren di luar rentang target training pada horizon multi-tahun.",
        }

    rows = []
    prev_lr = float(vals[-1]) if len(vals) > 0 else 0.0
    prev_rf = float(vals[-1]) if len(vals) > 0 else 0.0
    for step in range(horizon):
        yr = start_year + step
        pred_lr = max(0, int(round(float(lr_model.predict([[float(yr)]])[0]))))
        pred_rf = max(0, int(round(float(rf_model.predict([[float(yr)]])[0]))))
        growth_lr = round(((pred_lr - prev_lr) / prev_lr) * 100.0, 2) if prev_lr > 0 else 0.0
        growth_rf = round(((pred_rf - prev_rf) / prev_rf) * 100.0, 2) if prev_rf > 0 else 0.0
        rows.append({
            "tahun": yr,
            "periode": str(yr),
            "lr": pred_lr,
            "rf": pred_rf,
            "selisih": abs(pred_lr - pred_rf),
            "pertumbuhan_lr_pct": growth_lr,
            "pertumbuhan_rf_pct": growth_rf,
            "bawah": None,
            "atas": None,
            "uncertainty_validated": False,
            "status_kelayakan": "Terbatas (Data Historis < 6 Tahun)" if not sufficient else "Teruji dengan Peringatan Ekstrapolasi",
        })
        prev_lr = float(pred_lr)
        prev_rf = float(pred_rf)

    return {
        "ok": True,
        "historical": [{"tahun": years_hist[i], "aktual": int(round(vals[i]))} for i in range(n_obs)],
        "evaluation": eval_info,
        "uncertainty_validated": False,
        "ci_method": "Interval ketidakpastian statistik tidak ditampilkan karena observasi tahunan belum memadai untuk validasi residual out-of-sample.",
        "rows": rows,
    }


def mingguan_wom_days(year: int, month: int, week_idx: int) -> int:
    if week_idx < 4:
        return 7
    return int(calendar.monthrange(year, month)[1] - 21)


def wom_daily_to_periods(daily_rows, gap_dates):
    import calendar
    df_d = pd.DataFrame(daily_rows)
    if df_d.empty:
        return pd.DataFrame(columns=["th", "bl", "mg", "hari", "laju", "kasus_aktual"])
    df_d["tgl"] = pd.to_datetime(df_d["ym"].astype(str).str[:10])
    df_d = df_d.groupby("tgl", as_index=False)["target"].sum()

    idx = pd.date_range(df_d["tgl"].min(), df_d["tgl"].max(), freq="D")
    s = df_d.set_index("tgl")["target"].reindex(idx, fill_value=0.0).astype(float)

    gap_set = set()
    for g in gap_dates or []:
        try:
            gap_set.add(pd.to_datetime(str(g)[:10]))
        except Exception:
            pass
    if gap_set:
        s.loc[s.index.isin(list(gap_set))] = np.nan

    t = pd.DataFrame({"tgl": s.index, "n": s.values})
    t["th"] = t["tgl"].dt.year.astype(int)
    t["bl"] = t["tgl"].dt.month.astype(int)
    t["mg"] = np.minimum((t["tgl"].dt.day.astype(int) - 1) // 7 + 1, 4)

    g = t.groupby(["th", "bl", "mg"], as_index=False).agg(
        laju=("n", "mean"),
        hari=("tgl", "count"),
        kasus_aktual=("n", "sum"),
    )
    g = g.sort_values(["th", "bl", "mg"]).reset_index(drop=True)
    # Jika satu minggu penuh kosong, fallback interpolasi linear antar laju
    if g["laju"].isna().any():
        g["laju"] = g["laju"].interpolate(method="linear").bfill().ffill().fillna(0.0)
    return g


def build_wom_features(idx_pos: int, bl: int, mg: int, hist_rates):
    return [
        float(idx_pos),
        float(math.sin(2.0 * math.pi * bl / 12.0)),
        float(math.cos(2.0 * math.pi * bl / 12.0)),
        float(mg),
        float(hist_rates[-1]),
        float(hist_rates[-2]),
        float(hist_rates[-3]),
        float(hist_rates[-4]),
        float(np.mean(hist_rates[-4:])),
    ]


def cmd_wom_pipeline(payload):
    import calendar
    daily_rows = payload.get("daily_series", [])
    gap_dates = payload.get("gap_dates", [])
    yearly_series = payload.get("yearly_series", [])
    seed = int(payload.get("seed", 42))
    start_year = int(payload.get("start_year", 2026))
    end_year = int(payload.get("end_year", 2035))

    wom_df = wom_daily_to_periods(daily_rows, gap_dates)
    if len(wom_df) < 20:
        return {"ok": False, "error": "Data harian tidak mencukupi untuk pemodelan WOM M1–M4."}

    rates = wom_df["laju"].astype(float).tolist()
    bls = wom_df["bl"].astype(int).tolist()
    mgs = wom_df["mg"].astype(int).tolist()
    ths = wom_df["th"].astype(int).tolist()
    haris = wom_df["hari"].astype(int).tolist()

    # Susun matriks supervised setelah lag 4 (144 periode -> 140 observasi)
    X_rows = []
    y_vals = []
    y_diffs = []
    meta_rows = []
    for i in range(4, len(rates)):
        X_rows.append(build_wom_features(i, bls[i], mgs[i], rates[:i]))
        y_vals.append(rates[i])
        y_diffs.append(rates[i] - rates[i - 1])
        meta_rows.append((ths[i], bls[i], mgs[i], haris[i], rates[i]))

    X_all = np.asarray(X_rows, dtype=float)
    y_all = np.asarray(y_vals, dtype=float)
    yd_all = np.asarray(y_diffs, dtype=float)

    n_sup = len(X_all)
    n_train = max(20, int(round(n_sup * 0.70)))
    n_test = n_sup - n_train  # 98 TRAIN / 42 TEST saat n_sup=140

    X_tr, y_tr, yd_tr = X_all[:n_train], y_all[:n_train], yd_all[:n_train]
    X_te, y_te = X_all[n_train:], y_all[n_train:]
    meta_te = meta_rows[n_train:]
    rates_until_train = rates[:4 + n_train]

    # Pilih parameter & validasi internal di dalam TRAIN saja (TimeSeriesSplit)
    tscv = TimeSeriesSplit(n_splits=min(4, max(2, n_train // 20)))
    lr_cv_smapes = []
    for tr_i, val_i in tscv.split(X_tr):
        m_cv = LinearRegression().fit(X_tr[tr_i], y_tr[tr_i])
        p_cv = np.maximum(0.0, m_cv.predict(X_tr[val_i]))
        lr_cv_smapes.append(compute_smape(y_tr[val_i], p_cv))

    best_leaf = 3
    best_rf_cv = 1e9
    for cand_leaf in [2, 3, 5]:
        cv_scores = []
        for tr_i, val_i in tscv.split(X_tr):
            m_rf = RandomForestRegressor(n_estimators=300, min_samples_leaf=cand_leaf, random_state=seed, n_jobs=1)
            m_rf.fit(X_tr[tr_i], yd_tr[tr_i])
            pred_d = m_rf.predict(X_tr[val_i])
            prev_rates = np.asarray([rates[4 + k - 1] for k in val_i], dtype=float)
            p_cv = np.maximum(0.0, prev_rates + pred_d)
            cv_scores.append(compute_smape(y_tr[val_i], p_cv))
        mean_sc = float(np.mean(cv_scores))
        if mean_sc < best_rf_cv:
            best_rf_cv = mean_sc
            best_leaf = cand_leaf

    lr_train_model = LinearRegression().fit(X_tr, y_tr)
    rf_train_model = RandomForestRegressor(n_estimators=300, min_samples_leaf=best_leaf, random_state=seed, n_jobs=1).fit(X_tr, yd_tr)

    # Residual TRAIN dalam satuan rate harian
    lr_tr_pred = np.maximum(0.0, lr_train_model.predict(X_tr))
    rf_tr_pred = np.maximum(0.0, np.asarray([rates[4 + k - 1] for k in range(n_train)], dtype=float) + rf_train_model.predict(X_tr))
    lr_tr_smape = round(compute_smape(y_tr, lr_tr_pred), 2)
    rf_tr_smape = round(compute_smape(y_tr, rf_tr_pred), 2)
    lr_resid_std = float(np.std(y_tr - lr_tr_pred, ddof=1)) if n_train > 2 else 5.0
    rf_resid_std = float(np.std(y_tr - rf_tr_pred, ddof=1)) if n_train > 2 else 5.0

    # Evaluasi Backtest Rolling-Origin Multi-Horizon (H = 4, 8, 12 minggu) + One-Step-Ahead di subset TEST
    def run_backtest_horizon(model_obj, is_rf_diff: bool, horizon_h: int):
        preds_cases = []
        naive_cases = []
        act_cases = []
        for origin in range(0, max(1, n_test - horizon_h + 1)):
            hist_w = list(rates[:4 + n_train + origin])
            base_rate = float(hist_w[-1])
            for step_k in range(1, horizon_h + 1):
                t_idx = origin + step_k - 1
                if t_idx >= n_test:
                    break
                th_k, bl_k, mg_k, h_k, r_act_k = meta_te[t_idx]
                pos_k = 4 + n_train + t_idx
                feat = build_wom_features(pos_k, bl_k, mg_k, hist_w)
                raw_out = float(model_obj.predict([feat])[0])
                pred_rate = max(0.0, (hist_w[-1] + raw_out) if is_rf_diff else raw_out)
                hist_w.append(pred_rate)

                preds_cases.append(float(max(0, int(round(pred_rate * h_k)))))
                naive_cases.append(float(max(0, int(round(base_rate * h_k)))))
                act_cases.append(float(max(0, int(round(r_act_k * h_k)))))

        y_a = np.asarray(act_cases, dtype=float)
        y_p = np.asarray(preds_cases, dtype=float)
        y_n = np.asarray(naive_cases, dtype=float)
        smape_m = round(compute_smape(y_a, y_p), 2)
        smape_n = round(compute_smape(y_a, y_n), 2)
        mae_m = round(float(mean_absolute_error(y_a, y_p)), 2)
        rmse_m = round(float(math.sqrt(mean_squared_error(y_a, y_p))), 2)
        r2_m = compute_r2(y_a, y_p)
        beats = bool(smape_m <= smape_n)
        return {
            "horizon": horizon_h,
            "n_eval": int(len(y_a)),
            "mae": mae_m,
            "rmse": rmse_m,
            "smape": smape_m,
            "r2": round(r2_m, 3) if r2_m is not None else None,
            "naive_smape": smape_n,
            "naive_mae": round(float(mean_absolute_error(y_a, y_n)), 2),
            "beats_baseline": beats,
            "gate_passed": bool(beats and smape_m <= 20.0),
        }

    lr_bt = {h: run_backtest_horizon(lr_train_model, False, h) for h in [4, 8, 12]}
    rf_bt = {h: run_backtest_horizon(rf_train_model, True, h) for h in [4, 8, 12]}
    lr_1step = run_backtest_horizon(lr_train_model, False, 1)
    rf_1step = run_backtest_horizon(rf_train_model, True, 1)

    # REFIT seluruh 144 periode (140 supervised) setelah evaluasi selesai sebelum prakiraan masa depan
    lr_full_model = LinearRegression().fit(X_all, y_all)
    rf_full_model = RandomForestRegressor(n_estimators=300, min_samples_leaf=best_leaf, random_state=seed, n_jobs=1).fit(X_all, yd_all)

    def forecast_m1_m4(full_model, is_rf_diff: bool, cfg_code: str, gate_h12: dict, rate_resid_std: float):
        hist_f = list(rates)
        last_th, last_bl, last_mg = ths[-1], bls[-1], mgs[-1]
        cur_th, cur_bl, cur_mg = last_th, last_bl, last_mg
        pos_i = len(rates)
        step_num = 0
        out_rows = []
        target_end = (end_year, 12, 4)

        while (cur_th, cur_bl, cur_mg) < target_end:
            cur_mg += 1
            if cur_mg > 4:
                cur_mg = 1
                cur_bl += 1
            if cur_bl > 12:
                cur_bl = 1
                cur_th += 1

            step_num += 1
            feat = build_wom_features(pos_i, cur_bl, cur_mg, hist_f)
            raw_out = float(full_model.predict([feat])[0])
            pred_rate = max(0.0, (hist_f[-1] + raw_out) if is_rf_diff else raw_out)
            hist_f.append(pred_rate)
            pos_i += 1

            n_days = int(calendar.monthrange(cur_th, cur_bl)[1] - 21) if cur_mg == 4 else 7
            kasus = max(0, int(round(pred_rate * n_days)))
            margin_cases = 1.96 * rate_resid_std * math.sqrt(step_num) * n_days
            bawah = max(0, int(round(kasus - margin_cases)))
            atas = int(round(kasus + margin_cases))

            if step_num <= 12:
                tier = "Prediksi Teruji"
                allowed = bool(gate_h12["gate_passed"])
            elif step_num <= 52:
                tier = "Proyeksi Indikatif"
                allowed = False
            else:
                tier = "Simulasi Skenario"
                allowed = False

            if cur_th >= start_year:
                out_rows.append({
                    "config_code": cfg_code,
                    "skenario": "NONE",
                    "tahun": cur_th,
                    "bulan": cur_bl,
                    "minggu_ke": cur_mg,
                    "jumlah_hari": n_days,
                    "laju_harian": round(pred_rate, 4),
                    "kasus": kasus,
                    "batas_bawah": bawah,
                    "batas_atas": atas,
                    "tingkat_keandalan": tier,
                    "boleh_publikasi": allowed,
                })
        return out_rows

    lr_forecasts = forecast_m1_m4(lr_full_model, False, "LR_WOM", lr_bt[12], lr_resid_std)
    rf_forecasts = forecast_m1_m4(rf_full_model, True, "RF_WOM", rf_bt[12], rf_resid_std)

    # Skenario Simulasi M1–M4 Tahun 2026–2035 (Lampiran A exact daily-weighted integer sum)
    scen_res = cmd_projection_scenarios({"series": yearly_series, "start_year": start_year, "end_year": end_year})
    scen_rows = []
    for s_yr in scen_res.get("rows", []):
        yr = int(s_yr["tahun"])
        days_in_year = 366 if calendar.isleap(yr) else 365
        for scen_name, col_key in [
            ("Tren Berlanjut", "tren_berlanjut"),
            ("Melambat", "melambat"),
            ("Stagnan", "stagnan"),
        ]:
            annual_tot = int(s_yr[col_key])
            slots = []
            for mo in range(1, 13):
                for mg in range(1, 5):
                    nd = int(calendar.monthrange(yr, mo)[1] - 21) if mg == 4 else 7
                    exact_val = annual_tot * (nd / float(days_in_year))
                    slots.append([mo, mg, nd, exact_val])

            floors = [int(math.floor(x[3])) for x in slots]
            rem = annual_tot - sum(floors)
            # Distribusikan sisa pembulatan sesuai pecahan terbesar agar total tahun 100% eksak
            order_idx = sorted(range(len(slots)), key=lambda idx: (slots[idx][3] - floors[idx], -idx), reverse=True)
            for k in range(max(0, rem)):
                floors[order_idx[k % len(slots)]] += 1

            for idx, (mo, mg, nd, _) in enumerate(slots):
                k_val = max(0, floors[idx])
                scen_rows.append({
                    "config_code": "SCENARIO",
                    "skenario": scen_name,
                    "tahun": yr,
                    "bulan": mo,
                    "minggu_ke": mg,
                    "jumlah_hari": nd,
                    "laju_harian": round(k_val / float(nd), 4),
                    "kasus": k_val,
                    "batas_bawah": None,
                    "batas_atas": None,
                    "tingkat_keandalan": "Simulasi Skenario",
                    "boleh_publikasi": True,
                })

    return {
        "ok": True,
        "wom_periods_total": int(len(wom_df)),
        "wom_supervised": int(n_sup),
        "n_train": int(n_train),
        "n_test": int(n_test),
        "lr_wom": {
            "train_smape": lr_tr_smape,
            "cv_smape_mean": round(float(np.mean(lr_cv_smapes)), 2),
            "one_step": lr_1step,
            "backtest": lr_bt,
            "gate": lr_bt[12],
        },
        "rf_wom": {
            "diff_mode": True,
            "best_min_samples_leaf": best_leaf,
            "train_smape": rf_tr_smape,
            "cv_smape_mean": round(best_rf_cv, 2),
            "one_step": rf_1step,
            "backtest": rf_bt,
            "gate": rf_bt[12],
        },
        "forecasts": lr_forecasts + rf_forecasts + scen_rows,
    }


DATASET_SPECS = {
    "V1": {
        "train_file": "data training 70% cybercrime V1.csv",
        "test_file": "data testing 30% cybercrime V1.csv",
        "dim_cols": ["Wilayah", "Jenis_Kejahatan", "Jenis_Kelamin_Korban"],
        "label": "Dataset 1 (Wilayah × Jenis Kejahatan × Jenis Kelamin)",
    },
    "V2": {
        "train_file": "data training 70% cybercrime V2.csv",
        "test_file": "data testing 30% cybercrime V2.csv",
        "dim_cols": ["Platform", "Jenis_Kejahatan", "Jenis_Kelamin_Korban"],
        "label": "Dataset 2 (Platform × Jenis Kejahatan × Jenis Kelamin)",
    },
    "V3": {
        "train_file": "data training 70% cybercrime V3.csv",
        "test_file": "data testing 30% cybercrime V3.csv",
        "dim_cols": ["Wilayah", "Platform", "Jenis_Kelamin_Korban"],
        "label": "Dataset 3 (Wilayah × Platform × Jenis Kelamin)",
    },
}


def add_grouped_time_features(df: pd.DataFrame) -> pd.DataFrame:
    out = df.copy()
    out["Tahun"] = pd.to_numeric(out["Tahun"], errors="coerce").fillna(2023).astype(int)
    out["Bulan"] = pd.to_numeric(out["Bulan"], errors="coerce").fillna(1).astype(int)
    out["Minggu_Ke"] = pd.to_numeric(out["Minggu_Ke"], errors="coerce").fillna(1).astype(int)
    out["time_index"] = (out["Tahun"] - 2023) * 48 + (out["Bulan"] - 1) * 4 + out["Minggu_Ke"]
    out["sin_bulan"] = np.sin(2.0 * math.pi * out["Bulan"] / 12.0)
    out["cos_bulan"] = np.cos(2.0 * math.pi * out["Bulan"] / 12.0)
    return out


def load_grouped_dataset_frames(dataset_code: str, dataset_dir: str, split_mode: str = "csv", custom_files: dict = None):
    spec = DATASET_SPECS[dataset_code]
    dim_cols = spec["dim_cols"]
    base = Path(dataset_dir)
    if custom_files and custom_files.get("train_path") and custom_files.get("test_path"):
        tr_path = Path(custom_files["train_path"])
        te_path = Path(custom_files["test_path"])
    else:
        tr_path = base / spec["train_file"]
        te_path = base / spec["test_file"]
    if not tr_path.exists() or not te_path.exists():
        raise FileNotFoundError(f"Berkas CSV untuk {dataset_code} tidak ditemukan ({tr_path} / {te_path})")

    df_tr = pd.read_csv(tr_path)
    df_te = pd.read_csv(te_path)

    key_cols = ["Tahun", "Bulan", "Minggu_Ke"] + dim_cols
    tr_keys = set(map(tuple, df_tr[key_cols].to_numpy()))
    te_keys = set(map(tuple, df_te[key_cols].to_numpy()))
    overlap_count = int(len(tr_keys & te_keys))

    df_all = pd.concat([df_tr.assign(_split="train"), df_te.assign(_split="test")], ignore_index=True)

    # Catatan: CSV split bawaan adalah acak per minggu; dukung opsi split kronologis jika dipilih
    if split_mode == "chronological":
        df_all = add_grouped_time_features(df_all).sort_values(["Tahun", "Bulan", "Minggu_Ke"] + dim_cols).reset_index(drop=True)
        cutoff = int(round(len(df_all) * 0.70))
        df_tr = df_all.iloc[:cutoff].copy()
        df_te = df_all.iloc[cutoff:].copy()
        split_desc = "Split Kronologis 70:30 berdasarkan urutan waktu (Tahun, Bulan, Minggu_Ke)."
    else:
        df_tr = add_grouped_time_features(df_tr)
        df_te = add_grouped_time_features(df_te)
        split_desc = (
            "Menggunakan pembagian bawaan CSV 70% Training / 30% Testing (acak per minggu). "
            "Catatan metodologis: metrik TEST ini mengukur generalisasi antar-kombinasi minggu acak, bukan validasi forecasting masa depan ketat."
        )

    return df_tr, df_te, df_all, dim_cols, overlap_count, split_desc


def build_grouped_preprocessor(dim_cols):
    from sklearn.compose import ColumnTransformer
    from sklearn.preprocessing import OneHotEncoder

    num_cols = ["Tahun", "Bulan", "Minggu_Ke", "time_index", "sin_bulan", "cos_bulan"]
    return ColumnTransformer(
        transformers=[
            ("num", StandardScaler(), num_cols),
            ("cat", OneHotEncoder(handle_unknown="ignore", sparse_output=False), dim_cols),
        ]
    )


def eval_regression_metrics(y_true, y_pred):
    y_t = np.asarray(y_true, dtype=float)
    y_p = np.maximum(0.0, np.asarray(y_pred, dtype=float))
    mae = round(float(mean_absolute_error(y_t, y_p)), 4)
    rmse = round(float(math.sqrt(mean_squared_error(y_t, y_p))), 4)
    smape = round(compute_smape(y_t, y_p), 2)
    r2_raw = compute_r2(y_t, y_p)
    r2 = round(float(r2_raw), 4) if r2_raw is not None else None
    sum_t = float(np.sum(y_t))
    bias = round(float(((np.sum(y_p) - sum_t) / sum_t) * 100.0), 2) if sum_t > 0 else 0.0
    return {"mae": mae, "rmse": rmse, "smape": smape, "r2": r2, "bias": bias}


def build_future_grid(unique_dims_df: pd.DataFrame, start_year: int, end_year: int) -> pd.DataFrame:
    slots = []
    for yr in range(start_year, end_year + 1):
        for mo in range(1, 13):
            for mg in range(1, 5):
                nd = int(calendar.monthrange(yr, mo)[1] - 21) if mg == 4 else 7
                slots.append((yr, mo, mg, nd))
    slots_df = pd.DataFrame(slots, columns=["Tahun", "Bulan", "Minggu_Ke", "jumlah_hari"])
    # Cross join slots (480) dengan kombinasi dimensi observasi
    slots_df["_k"] = 1
    dims_df = unique_dims_df.copy()
    dims_df["_k"] = 1
    grid = slots_df.merge(dims_df, on="_k", how="inner").drop(columns=["_k"])
    return add_grouped_time_features(grid)


def cmd_grouped_train_all(payload):
    from sklearn.pipeline import Pipeline

    dataset_dir = payload.get("dataset_dir")
    dataset_files = payload.get("dataset_files", {}) or {}
    artifact_dir = Path(payload.get("artifact_dir", "storage/app/ml_models"))
    artifact_dir.mkdir(parents=True, exist_ok=True)
    datasets = payload.get("datasets", ["V1", "V2", "V3"])
    split_mode = payload.get("split_mode", "csv")
    seed = int(payload.get("seed", 42))
    n_estimators = int(payload.get("n_estimators", 80))
    min_samples_leaf = int(payload.get("min_samples_leaf", 3))
    max_depth = int(payload.get("max_depth", 18))
    start_year = int(payload.get("start_year", 2026))
    end_year = int(payload.get("end_year", 2035))

    models_out = []
    weekly_forecasts = []
    dataset_summaries = {}

    for ds_code in datasets:
        if ds_code not in DATASET_SPECS:
            continue
        df_tr, df_te, df_all, dim_cols, overlap_count, split_desc = load_grouped_dataset_frames(
            ds_code, dataset_dir, split_mode=split_mode, custom_files=dataset_files.get(ds_code)
        )
        feat_cols = ["Tahun", "Bulan", "Minggu_Ke", "time_index", "sin_bulan", "cos_bulan"] + dim_cols
        unique_dims = df_all[dim_cols].drop_duplicates().reset_index(drop=True)
        X_tr = df_tr[feat_cols]
        X_te = df_te[feat_cols]

        dataset_summaries[ds_code] = {
            "dataset_code": ds_code,
            "label": DATASET_SPECS[ds_code]["label"],
            "dim_cols": dim_cols,
            "n_train": int(len(df_tr)),
            "n_test": int(len(df_te)),
            "overlap_count": overlap_count,
            "split_desc": split_desc,
            "train_total_kasus": int(df_tr["Total_Kasus"].sum()),
            "test_total_kasus": int(df_te["Total_Kasus"].sum()),
            "train_total_kerugian": int(df_tr["Jumlah_Kerugian_Rp"].sum()),
            "test_total_kerugian": int(df_te["Jumlah_Kerugian_Rp"].sum()),
        }

        # Grid masa depan 2026..2035 untuk seluruh kombinasi dimensi dataset ini
        future_grid = build_future_grid(unique_dims, start_year, end_year)
        X_fut = future_grid[feat_cols]

        # Simpan prediksi agregat mingguan per (algorithm, tahun, bulan, minggu_ke) agar 2 target digabung per baris DB
        agg_bucket = {}

        for target_col, use_log1p in [("Total_Kasus", False), ("Jumlah_Kerugian_Rp", True)]:
            y_tr_raw = pd.to_numeric(df_tr[target_col], errors="coerce").fillna(0.0).to_numpy(dtype=float)
            y_te_raw = pd.to_numeric(df_te[target_col], errors="coerce").fillna(0.0).to_numpy(dtype=float)
            y_tr_fit = np.log1p(np.maximum(0.0, y_tr_raw)) if use_log1p else y_tr_raw

            # Naive baseline: rata-rata per kombinasi dimensi pada TRAIN
            dim_means = df_tr.groupby(dim_cols, as_index=False)[target_col].mean().rename(columns={target_col: "_naive"})
            te_merged = df_te[dim_cols].merge(dim_means, on=dim_cols, how="left")
            naive_pred = te_merged["_naive"].fillna(float(np.mean(y_tr_raw))).to_numpy(dtype=float)
            naive_metrics = eval_regression_metrics(y_te_raw, naive_pred)

            for algo_code, algo_name, estimator in [
                ("LR", "Linear Regression", LinearRegression()),
                ("RF", "Random Forest Regressor", RandomForestRegressor(
                    n_estimators=n_estimators,
                    max_depth=max_depth,
                    min_samples_leaf=min_samples_leaf,
                    random_state=seed,
                    n_jobs=-1,
                )),
            ]:
                pipe = Pipeline([
                    ("prep", build_grouped_preprocessor(dim_cols)),
                    ("est", estimator),
                ])
                pipe.fit(X_tr, y_tr_fit)

                tr_raw_pred = pipe.predict(X_tr)
                te_raw_pred = pipe.predict(X_te)
                fut_raw_pred = pipe.predict(X_fut)

                if use_log1p:
                    tr_exp = np.maximum(0.0, np.expm1(np.clip(tr_raw_pred, -20.0, 26.0)))
                    # Kalibrasi faktor smearing TRAIN agar transformasi log1p tidak bias-bawah saat dijumlahkan ke Rupiah
                    sum_tr_exp = float(np.sum(tr_exp))
                    smear = float(np.clip(float(np.sum(y_tr_raw)) / sum_tr_exp, 1.0, 50.0)) if sum_tr_exp > 0 else 1.0
                    tr_pred = tr_exp * smear
                    te_pred = np.maximum(0.0, np.expm1(np.clip(te_raw_pred, -20.0, 26.0))) * smear
                    fut_pred = np.maximum(0.0, np.expm1(np.clip(fut_raw_pred, -20.0, 26.0))) * smear
                else:
                    smear = 1.0
                    tr_pred = np.maximum(0.0, tr_raw_pred)
                    te_pred = np.maximum(0.0, te_raw_pred)
                    fut_pred = np.maximum(0.0, fut_raw_pred)

                # Agregasi periode mingguan pada TEST untuk evaluasi tingkat periode juga
                tr_eval = eval_regression_metrics(y_tr_raw, tr_pred)
                te_eval = eval_regression_metrics(y_te_raw, te_pred)

                # Evaluasi agregat mingguan (Tahun, Bulan, Minggu_Ke)
                te_period_df = pd.DataFrame({
                    "Tahun": df_te["Tahun"].to_numpy(),
                    "Bulan": df_te["Bulan"].to_numpy(),
                    "Minggu_Ke": df_te["Minggu_Ke"].to_numpy(),
                    "actual": y_te_raw,
                    "pred": te_pred,
                    "naive": naive_pred,
                }).groupby(["Tahun", "Bulan", "Minggu_Ke"], as_index=False).sum()
                period_eval = eval_regression_metrics(te_period_df["actual"], te_period_df["pred"])
                period_naive = eval_regression_metrics(te_period_df["actual"], te_period_df["naive"])

                artifact_file = artifact_dir / f"model_{ds_code}_{target_col}_{algo_code}.pkl"
                with open(artifact_file, "wb") as fh:
                    pickle.dump({
                        "pipeline": pipe,
                        "dataset_code": ds_code,
                        "target_metric": target_col,
                        "use_log1p": use_log1p,
                        "smear_factor": smear,
                        "algorithm": algo_code,
                        "dim_cols": dim_cols,
                        "feat_cols": feat_cols,
                        "unique_dims": unique_dims.to_dict(orient="records"),
                    }, fh)

                # Kumpulkan prediksi agregat masa depan (ALL)
                fut_tmp = pd.DataFrame({
                    "tahun": future_grid["Tahun"].to_numpy(dtype=int),
                    "bulan": future_grid["Bulan"].to_numpy(dtype=int),
                    "minggu_ke": future_grid["Minggu_Ke"].to_numpy(dtype=int),
                    "jumlah_hari": future_grid["jumlah_hari"].to_numpy(dtype=int),
                    "val": fut_pred,
                }).groupby(["tahun", "bulan", "minggu_ke", "jumlah_hari"], as_index=False)["val"].sum()

                for _, r in fut_tmp.iterrows():
                    k = (ds_code, algo_code, int(r["tahun"]), int(r["bulan"]), int(r["minggu_ke"]), int(r["jumlah_hari"]))
                    if k not in agg_bucket:
                        agg_bucket[k] = {"pred_kasus": 0.0, "pred_kerugian_rp": 0.0}
                    if target_col == "Total_Kasus":
                        agg_bucket[k]["pred_kasus"] = round(float(r["val"]), 2)
                    else:
                        agg_bucket[k]["pred_kerugian_rp"] = round(float(r["val"]), 2)

                models_out.append({
                    "dataset_code": ds_code,
                    "target_metric": target_col,
                    "use_log1p": use_log1p,
                    "algorithm": algo_code,
                    "algorithm_name": algo_name,
                    "artifact_path": str(artifact_file),
                    "n_train": int(len(df_tr)),
                    "n_test": int(len(df_te)),
                    "overlap_count": overlap_count,
                    "split_note": split_desc,
                    "train_metrics": tr_eval,
                    "test_metrics": te_eval,
                    "naive_metrics": naive_metrics,
                    "period_test_metrics": period_eval,
                    "period_naive_metrics": period_naive,
                    "beats_naive_period": bool(period_eval["smape"] <= period_naive["smape"]),
                    "extrapolation_warning": (
                        "Random Forest tidak mengekstrapolasi tren naik/turun di luar tahun latih 2023–2025 (cenderung datar/berulang)."
                        if algo_code == "RF"
                        else "Linear Regression mengekstrapolasi tren linier; prediksi negatif otomatis dibatasi minimum 0."
                    ),
                })

        for (d_c, al_c, yr, mo, mg, nd), vals in sorted(agg_bucket.items()):
            weekly_forecasts.append({
                "dataset_code": d_c,
                "algorithm": al_c,
                "tahun": yr,
                "bulan": mo,
                "minggu_ke": mg,
                "jumlah_hari": nd,
                "pred_kasus": vals["pred_kasus"],
                "pred_kerugian_rp": vals["pred_kerugian_rp"],
                "tingkat_keandalan": "Proyeksi / Skenario (2026–2035)" if yr > 2026 else "Proyeksi Jangka Pendek",
            })

    return {
        "ok": True,
        "dataset_summaries": dataset_summaries,
        "models": models_out,
        "weekly_forecasts": weekly_forecasts,
    }


def cmd_grouped_predict_slice(payload):
    artifact_dir = Path(payload.get("artifact_dir", "storage/app/ml_models"))
    ds_code = payload.get("dataset_code", "V1")
    filters = payload.get("filters", {}) or {}
    start_year = int(payload.get("start_year", 2026))
    end_year = int(payload.get("end_year", 2035))

    rows_by_key = {}
    fut_grid = None
    feat_cols = None
    fut_tahun = None
    fut_bulan = None
    fut_minggu = None
    fut_hari = None

    for algo_code in ["LR", "RF"]:
        for target_col in ["Total_Kasus", "Jumlah_Kerugian_Rp"]:
            art_path = artifact_dir / f"model_{ds_code}_{target_col}_{algo_code}.pkl"
            if not art_path.exists():
                return {"ok": False, "error": f"Artefak model {art_path.name} belum dilatih."}
            with open(art_path, "rb") as fh:
                bundle = pickle.load(fh)

            if fut_grid is None:
                dims_df = pd.DataFrame(bundle["unique_dims"])
                for col, val in filters.items():
                    if val and val != "Semua" and col in dims_df.columns:
                        dims_df = dims_df[dims_df[col] == val]
                if dims_df.empty:
                    return {"ok": True, "rows": []}
                feat_cols = bundle["feat_cols"]
                fut_grid = build_future_grid(dims_df, start_year, end_year)
                fut_tahun = fut_grid["Tahun"].to_numpy(dtype=int)
                fut_bulan = fut_grid["Bulan"].to_numpy(dtype=int)
                fut_minggu = fut_grid["Minggu_Ke"].to_numpy(dtype=int)
                fut_hari = fut_grid["jumlah_hari"].to_numpy(dtype=int)

            pipe = bundle["pipeline"]
            est = getattr(pipe, "named_steps", {}).get("est")
            if est is not None and hasattr(est, "n_jobs"):
                est.n_jobs = 1

            raw_pred = pipe.predict(fut_grid[feat_cols])
            if bundle.get("use_log1p"):
                smear = float(bundle.get("smear_factor", 1.0))
                pred = np.maximum(0.0, np.expm1(np.clip(raw_pred, -20.0, 26.0))) * smear
            else:
                pred = np.maximum(0.0, raw_pred)

            tmp = pd.DataFrame({
                "tahun": fut_tahun,
                "bulan": fut_bulan,
                "minggu_ke": fut_minggu,
                "jumlah_hari": fut_hari,
                "val": pred,
            }).groupby(["tahun", "bulan", "minggu_ke", "jumlah_hari"], as_index=False)["val"].sum()

            for _, r in tmp.iterrows():
                k = (algo_code, int(r["tahun"]), int(r["bulan"]), int(r["minggu_ke"]), int(r["jumlah_hari"]))
                if k not in rows_by_key:
                    rows_by_key[k] = {"pred_kasus": 0.0, "pred_kerugian_rp": 0.0}
                if target_col == "Total_Kasus":
                    rows_by_key[k]["pred_kasus"] = round(float(r["val"]), 2)
                else:
                    rows_by_key[k]["pred_kerugian_rp"] = round(float(r["val"]), 2)

    out_rows = [
        {
            "dataset_code": ds_code,
            "algorithm": k[0],
            "tahun": k[1],
            "bulan": k[2],
            "minggu_ke": k[3],
            "jumlah_hari": k[4],
            "pred_kasus": v["pred_kasus"],
            "pred_kerugian_rp": v["pred_kerugian_rp"],
        }
        for k, v in sorted(rows_by_key.items())
    ]
    return {"ok": True, "rows": out_rows}


def main():
    raw_in = sys.stdin.read()
    payload = json.loads(raw_in)
    cmd = payload.get("command")
    try:
        if cmd == "eda":
            out = cmd_eda(payload)
        elif cmd == "train":
            out = cmd_train(payload)
        elif cmd == "evaluate_test":
            out = cmd_evaluate_test(payload)
        elif cmd == "forecast":
            out = cmd_forecast(payload)
        elif cmd == "projection_scenarios":
            out = cmd_projection_scenarios(payload)
        elif cmd == "yearly_analysis":
            out = cmd_yearly_analysis(payload)
        elif cmd == "wom_pipeline":
            out = cmd_wom_pipeline(payload)
        elif cmd == "grouped_train_all":
            out = cmd_grouped_train_all(payload)
        elif cmd == "grouped_predict_slice":
            out = cmd_grouped_predict_slice(payload)
        else:
            out = {"ok": False, "error": f"Unknown command: {cmd}"}
    except Exception as exc:
        out = {"ok": False, "error": str(exc)}
    print(json.dumps(out))


if __name__ == "__main__":
    main()
