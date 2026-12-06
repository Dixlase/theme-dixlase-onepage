<?php

/**
 * This file is part of Dixlase OnePage.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * Dixlase OnePage is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU General Public License version 3 or later, as published
 *       by the Free Software Foundation; or
 *
 *   (b) a commercial license agreement obtained from exc-D inc.
 *
 * Unless you have entered into a commercial license agreement, this
 * file is governed by the GPL terms below.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

return [
    /*
    |--------------------------------------------------------------------------
    | Dixlase Default Theme Admin Language Lines (Japanese)
    |--------------------------------------------------------------------------
    */

    'settings' => [
        'title' => 'テーマ設定',
        'updated_successfully' => 'テーマ設定が更新されました',
        'select_logo_image' => 'ロゴ画像を選択',
        'select_favicon_image' => 'ファビコンを選択',

        // Header Section
        'header' => [
            'title' => 'ヘッダー・ファビコン設定',
            'header_logo' => 'ヘッダーロゴ',
            'header_logo_help' => 'サイトヘッダーに表示するロゴ画像を設定します。',
            'header_logo_dark' => 'ヘッダーロゴ（ダークモード用）',
            'header_logo_dark_help' => '任意。指定すると、ダークモード時は上のライトモード用ロゴに代わってこちらが表示されます。未指定の場合はライト用ロゴに `filter: invert(1)` を fallback で当てて、単色マークがダーク背景で潰れないようにします。多色マークの場合は色相まで反転してちぐはぐになるので、その場合はダーク用ロゴを明示的にアップロードしてください。',
            'favicon' => 'ファビコン',
            'favicon_help' => 'ブラウザのタブに表示されるアイコンを設定します。（推奨サイズ: 32x32px または 64x64px）',
        ],

        // Hero Section
        'hero' => [
            'title' => 'ヒーローセクション設定',

            // ヒーローの高さ、または出すかどうか
            'height' => [
                'title' => 'ヒーローの高さ',
                'none' => 'なし',
                'custom' => 'カスタム',
                'full' => 'フルスクリーン',
                'help' => '「なし」はヒーローを出さず、ページはコンテンツから始まります。「フルスクリーン」はウィンドウいっぱい（管理バーが出ているときはその分を引いた高さ）になります。',
                'custom_help' => 'ウィンドウの高さに対する割合（:min〜:max%）。最小値なので、テキストが収まらないヒーローは切り取られずに伸びます。',
            ],
            'basic_settings' => '基本設定',
            'background_section' => '背景設定',
            'background_image' => 'ヒーロー背景画像',
            'background_image_help' => '全画面ヒーローエリアの背景画像。動画が再生できない場合のフォールバックとしても使用されます。',
            'select_background_image' => '背景画像を選択',
            'background_video' => 'ヒーロー背景動画',
            'background_video_help' => 'ヒーローエリアの背景動画。対応ブラウザでミュート自動再生されます。再生できない場合は画像にフォールバックします。',
            'select_background_video' => '背景動画を選択',
            'background_dim' => [
                'title' => 'ヒーロー背景の明るさ',
                'label' => '背景の画像・動画を暗くする',
                'help' => '背景の画像や動画の上に半透明の層を重ね、ヒーローの文字を読みやすくします。オフにすると、画像や動画を元の明るさで表示します。',
            ],
            'foreground_image' => 'ヒーロー前景画像',
            'foreground_image_help' => 'ヒーローの見出しとボタンの下に配置する画像（例: プロダクトや管理画面のスクリーンショット）。設定するとヒーロー内のテキストが上寄せになり、画像表示スペースが確保されます。未設定の場合はテキストが垂直方向中央に留まります。',
            'select_foreground_image' => '前景画像を選択',
            'content_section' => 'コンテンツ',
            'main_title_label' => 'メインタイトル',
            'main_title' => 'メインタイトル',
            'main_title_help' => 'ヒーローエリアの大見出し',
            'text_color' => [
                'title' => 'ヒーロー文字色',
                'main_title' => 'メインタイトル',
                'sub_title' => 'サブタイトル',
                'mode_default' => 'テーマの色',
                'mode_custom' => '指定した色',
                'light' => 'ライト',
                'dark' => 'ダーク',
                'dark_hint' => 'ダークを空にすると、ライトの色を使います。',
                'help' => 'ヒーローのメインタイトルとサブタイトルの文字色。「テーマの色」はテーマがもともと持っている色のままにします。ボタンの文字は対象外です。読みやすさがボタンの背景色で決まるため、テーマの色のままにしています。',
            ],
            'gradient' => [
                'title' => 'ヒーロー背景色',
                'help' => 'ヒーローテキスト背後の背景塗り。ヒーロー背景画像も背景動画も設定されていない場合のみ表示されます (画像・動画はこの塗りより優先)。プライマリカラー選択時は、グラデーション 2 色目がページ body 色 (ライト / ダーク) に自動でマッチして、hero がシームレスに周囲に溶け込むように描画されます。',
                'shape_label' => '形状',
                'shape_radial' => '円形',
                'shape_linear_vertical' => '線形 (上下)',
                'shape_solid' => '単色',
                'color_label' => '色',
                'mode_primary' => 'プライマリカラー',
                'mode_custom' => '任意の色',
                'custom_color_label' => '色 1 (中心 / 上)',
                'custom_color_2_label' => '色 2 (外側 / 下)',
                'custom_color_solid_label' => '色',
                'custom_color_light' => 'ライト',
                'custom_color_dark' => 'ダーク',
                'custom_color_dark_hint' => '空欄のままだとライトと同じ色になります。',
            ],
            'sub_title_label' => 'サブタイトル',
            'sub_title' => 'サブタイトル',
            'sub_title_help' => 'ヒーローエリアの説明文',
            'primary_button' => 'プライマリーボタン',
            'button_text' => 'ボタンテキスト',
            'button_link' => 'ボタンリンク',
            'secondary_button' => 'セカンダリーボタン',
            'button_secondary_text' => 'ボタンテキスト',
            'button_secondary_link' => 'ボタンリンク',
            'buttons' => [
                'title' => 'ヒーローボタン',
                'primary_enable' => 'プライマリボタンを表示する',
                'secondary_enable' => 'セカンダリボタンを表示する',
                'help' => 'OFFにするとボタンが非表示になります。テキストとリンクの設定は保持され、ONに戻すと復活します。',
                'primary_target' => 'プライマリボタンのターゲット',
                'secondary_target' => 'セカンダリボタンのターゲット',
                'target_self' => '同じウィンドウ',
                'target_blank' => '新しいウィンドウ',
            ],
            'edit_title' => 'ヒーローテキスト',
            'edit_help' => 'ヒーローのタイトルとサブタイトルを編集します。プレビュー側のテキストをクリックしても同じ内容を編集できます。',
        ],

        // Footer Section
        'footer' => [
            'title' => 'フッター設定',
            'description' => 'フッター説明文',
            'description_help' => 'フッターに表示される説明文',
            'links' => 'フッターリンク',
            'links_help' => 'フッターに表示するリンク一覧',
            'link_title' => 'タイトル',
            'link_url' => 'URL',
            'add_link' => 'リンクを追加',
            'remove_link' => 'リンクを削除',
            'copyright_section' => 'コピーライト',
            'copyright' => 'コピーライト',
            'copyright_help' => 'フッターに表示するコピーライト文。`©` と現在の年は自動で前置されます(年をまたぐと自動更新)。その後の文字だけを編集してください。',
            'sns_title' => 'SNSリンク',
            'sns_social_media' => 'ソーシャルメディア',
            'sns_professional' => 'プロフェッショナル',
            'sns_other' => 'その他',
            'sns_username' => 'ユーザー名',
            'sns_reorder' => 'ドラッグで並び替え',
            'sns_reorder_help' => 'つまみをドラッグすると、アイコンの並び順を変えられます。表示されるのはユーザー名を入れたサービスだけです。',
            'sns_invite_code' => '招待コード',
            'sns_instagram' => 'Instagram URL',
            'sns_x' => 'X (Twitter) URL',
            'sns_facebook' => 'Facebook URL',
            'sns_tiktok' => 'TikTok URL',
            'sns_bluesky' => 'Bluesky URL',
            'sns_threads' => 'Threads URL',
            'sns_linkedin' => 'LinkedIn URL',
            'sns_youtube' => 'YouTube URL',
            'sns_pinterest' => 'Pinterest URL',
            'sns_discord' => 'Discord URL',
            'sns_github' => 'GitHub URL',
        ],

        // Primary Color
        'primary_color' => [
            'title' => 'プライマリカラー',
            'help' => 'ボタンやリンクに使用するアクセントカラーを選択します。',
            'blue' => 'ブルー',
            'purple' => 'パープル',
            'green' => 'グリーン',
            'red' => 'レッド',
            'orange' => 'オレンジ',
            'yellow' => 'イエロー',
            'brown' => 'ブラウン',
            'pink' => 'ピンク',
            'indigo' => 'インディゴ',
            'black' => 'ブラック',
            'gray' => 'グレー',
        ],

        // Typography Section
        'typography' => [
            'title' => 'タイポグラフィ',
            'heading_font_family' => '見出しフォント',
            'heading_font_family_help' => 'サイト名、ヒーロータイトル、フロントの見出し (h1〜h4) 全てに適用されるフォント。本文はシステムフォントスタックのまま。フォントは Bunny Fonts で配信 (プライバシー配慮 / Cookie なし)。',
            'font_cormorant' => 'Cormorant Garamond',
            'font_cormorant_description' => '上品な古典セリフ。書籍的 / 編集的な佇まい。Latin 専用のため、日本語はシステム明朝で描画される。',
            'font_jost' => 'Jost',
            'font_jost_description' => 'モダンなジオメトリック・サンセリフ。クリーンで技術的な印象。Latin 専用のため、日本語はシステムゴシックで描画される。',
            'font_noto_sans_jp' => 'Noto Sans JP',
            'font_noto_sans_jp_description' => '汎用サンセリフ、日本語カバレッジ完全。安全なデフォルト。',
            'font_noto_serif_jp' => 'Noto Serif JP',
            'font_noto_serif_jp_description' => '伝統的な日本語セリフ体。線のコントラストが明確。',
            'apply_to' => '適用範囲',
            'apply_to_help' => 'OFF にした箇所はシステムフォント (デフォルト) のままになります。例えば「ヒーローと見出しは明朝、ヘッダーはプレーンなサンセリフ」といった使い分けが可能です。',
            'apply_header' => 'ヘッダーのサイト名',
            'apply_hero' => 'ヒーローのタイトル',
            'apply_footer' => 'フッターのサイト名',
            'apply_content' => 'ページ内の見出し (h1〜h4)',
            'tracking' => 'トラッキング (字間)',
            'tracking_help' => 'リージョンごとの letter-spacing を em 単位で指定。マイナス値で詰め、プラス値で広げる。範囲は −0.1em 〜 0.3em。',
        ],

        // Appearance Section
        'appearance' => [
            'title' => '外観モード',
            'description' => 'テーマの外観モード（ライト/ダーク）を設定します。',
            'mode_auto' => '自動',
            'mode_light' => 'ライト',
            'mode_dark' => 'ダーク',
            'mode_help' => '自動: ユーザーのシステム設定に従います / ライト: 明るいテーマ / ダーク: 暗いテーマ',
            'toggle_title' => 'フロントの外観切替',
            'placement_footer' => 'フッターに表示する',
            'placement_float' => 'ウィンドウの右下に固定で表示する',
            'toggle_help' => '訪問者が外観モード（自動・ライト・ダーク）を切り替えられるボタンを配置します。訪問者の選択は上の既定値を上書きし、ブラウザに保存されます。',
        ],

        // ページの先頭へ戻る
        'back_to_top' => [
            'title' => 'ページの先頭へ戻る',
            'enable' => 'ウィンドウの右下に固定で表示する',
            'help' => '訪問者をページの先頭へ戻すボタンを配置します。スクロールしてから現れるので、ウィンドウより短いページでは表示されません。外観切替も右下に固定している場合は、その上に重なります。',
        ],

        // ヒーローとフッターの間に何を表示するか
        'front_page_body' => [
            'title' => 'フロントページの本文',
            'core_option' => 'フロントページ編集で作成した本文',
            'help' => 'フロントページのヒーローとフッターの間に何を表示するか。プラグインが自分の本文を提供できます（ブログのトップページ、特定の固定ページなど）。プラグインの本文はそのプラグインが自分の設定で描くので、ブログトップならブログ設定のとおりに表示されます。',
            'no_providers' => 'いまフロントページの本文を提供しているプラグインがないため、選べるのはフロントページ編集で作成した本文だけです。提供するプラグインを入れると、その選択肢がここに増えます。',
            'unsupported' => 'この Dixlase はフロントページ本文の Contract を持っていないため、選べるのはフロントページ編集で作成した本文だけです。Dixlase 0.2.18 以降で使えます。',
            'core_setting_wins' => 'いまサイト設定でフロントページがテーマ以外に設定されています。これは Dixlase がこのテーマを描く前に解決するため、その間この選択は効きません。',
        ],

        // Default locale (primary language the theme settings are authored in)
        'default_locale' => [
            'title' => 'デフォルト言語',
            'auto' => '自動 (サイトの既定言語を使用)',
            'help' => 'ヒーロー文言など翻訳対象設定を「どの言語で書いたか」を指定します。翻訳マネージャの言語セレクタからこの言語が除外され、この言語のビュアーに対してはフロントが primary 値を直接表示します。',
        ],

        // Plugin Integration
        'plugins' => [
            'menu' => [
                'title' => 'ヘッダーメニュー',
                'select_menu' => 'メニューを選択',
                'none' => 'メニューなし',
                'help' => 'ヘッダーナビゲーションに表示するメニューを選択します。',
            ],
            'footer_menu' => [
                'title' => 'フッターメニュー',
                'help' => 'フッターに表示するメニューを選択します。',
                'plugin_required' => 'フッターメニューを選択するには、DixlaseMenusプラグインをインストール・有効化してください。',
            ],
            'inquiry' => [
                'title' => 'お問い合わせフォーム',
                'enable' => 'フッター上部にお問い合わせフォームを表示する',
                'help' => 'フッターの上にお問い合わせフォームセクションを表示します。',
                'plugin_required' => 'お問い合わせフォームを使用するには、DixlaseInquiryプラグインをインストール・有効化してください。',
                'not_configured' => 'お問い合わせプラグインの設定が完了していないため、フロントページにフォームが表示されません。お問い合わせプラグインの設定で管理者メールアドレスを設定してください。',
                'configure_link' => 'お問い合わせプラグインの設定を開く',
            ],
        ],

        // Header Menu
        'header_menu' => [
            'edit_badge' => 'メニューを編集',
            'confirm_title' => 'ヘッダーメニューを編集しますか？',
            'confirm_message' => 'OKでメニュー編集に移動します。<br>保存していない内容は失われます。',
            'confirm_ok' => 'OK',
        ],

        // Footer Menu
        'footer_menu' => [
            'edit_badge' => 'メニューを編集',
            'confirm_title' => 'フッターメニューを編集しますか？',
            'confirm_message' => 'OKでメニュー編集に移動します。<br>保存していない内容は失われます。',
            'confirm_ok' => 'OK',
        ],

        // Front Page Content
        'front_content' => [
            'edit_badge' => 'フロントページを編集',
            'confirm_title' => 'フロントページを編集しますか？',
            'confirm_message' => 'OKでフロントページ編集に移動します。<br>保存していない内容は失われます。',
            'confirm_ok' => 'OK',
        ],

        // Inquiry Form
        'inquiry_form' => [
            'edit_badge' => 'お問い合わせフォームを編集',
            'confirm_title' => 'お問い合わせフォームを編集しますか？',
            'confirm_message' => 'OKでお問い合わせフォーム設定に移動します。<br>保存していない内容は失われます。',
            'confirm_ok' => 'OK',
        ],

        // Editor UI
        'editor' => [
            'preview_title' => 'テーマプレビュー',
            'click_to_edit' => 'クリックで編集',
            'sidebar_open' => '設定パネルを開く',
            'sidebar_close' => '設定パネルを閉じる',
        ],
    ],

    'validation' => [
        'link_scheme_not_allowed' => 'このリンクは許可されていないスキームを使用しています。http、https、mailto、tel、または / で始まるパスを指定してください。',
    ],
];
