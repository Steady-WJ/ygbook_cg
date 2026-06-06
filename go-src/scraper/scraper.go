package scraper

import (
	"fmt"
	"io"
	"net/http"
	"regexp"
	"strings"
	"time"

	"ygbook/config"
)

var (
	WatermarkPatterns = []*regexp.Regexp{
		regexp.MustCompile(`(?i)www\.[a-zA-Z0-9][-a-zA-Z0-9]{0,62}(\.[a-zA-Z0-9][-a-zA-Z0-9]{0,62})+`),
		regexp.MustCompile(`请记住本书首发域名：.*`),
		regexp.MustCompile(`顶点小说网?更新最快.*`),
		regexp.MustCompile(`无弹窗小说网.*`),
		regexp.MustCompile(`最新章节(?:免费)?阅读.*`),
		regexp.MustCompile(`手机用户请(?:浏览|访问).*`),
		regexp.MustCompile(`推荐阅读\s*[:：].*`),
		regexp.MustCompile(`本书来自.*`),
		regexp.MustCompile(`如果您觉得.*`),
		regexp.MustCompile(`最新最快.*`),
	}
	HtmlTagPattern = regexp.MustCompile(`<[^>]*>`)
	SpacesPattern  = regexp.MustCompile(`\s+`)
)

func CleanNovelContent(content string) string {
	cleaned := content
	for _, pattern := range WatermarkPatterns {
		cleaned = pattern.ReplaceAllString(cleaned, "")
	}
	return cleaned
}

func IsValidNovelContent(content string) bool {
	if content == "" {
		return false
	}

	scraperConf := config.GlobalConfig.Scraper

	// 1. Strip HTML tags to get raw text
	rawText := HtmlTagPattern.ReplaceAllString(content, "")
	rawText = strings.ReplaceAll(rawText, "&nbsp;", "")
	rawText = SpacesPattern.ReplaceAllString(rawText, "")

	// 2. Validate length
	runeCount := len([]rune(rawText))
	if runeCount < scraperConf.PickMinLength {
		return false
	}

	lowerText := strings.ToLower(rawText)

	// 3. Check against default bad keywords
	for _, kw := range scraperConf.PickBadKeywords {
		if kw != "" && strings.Contains(lowerText, strings.ToLower(kw)) {
			return false
		}
	}

	// 4. Check against repick signs (章节重采标记)
	for _, sign := range scraperConf.RepickSigns {
		if sign != "" && strings.Contains(lowerText, strings.ToLower(sign)) {
			return false
		}
	}

	return true
}

func FetchChapter(targetURL string) (string, error) {
	client := &http.Client{
		Timeout: 10 * time.Second,
	}

	req, err := http.NewRequest("GET", targetURL, nil)
	if err != nil {
		return "", err
	}
	req.Header.Set("User-Agent", "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/110.0.0.0 Safari/537.36")

	resp, err := client.Do(req)
	if err != nil {
		return "", err
	}
	defer resp.Body.Close()

	if resp.StatusCode != http.StatusOK {
		return "", fmt.Errorf("http response error: status %d", resp.StatusCode)
	}

	bodyBytes, err := io.ReadAll(resp.Body)
	if err != nil {
		return "", err
	}

	return string(bodyBytes), nil
}

func FetchAndValidate(targetURL string) (string, error) {
	scraperConf := config.GlobalConfig.Scraper
	retryCount := 0
	maxRetries := scraperConf.PickRetry

	var content string
	var err error

	for retryCount < maxRetries {
		content, err = FetchChapter(targetURL)
		if err == nil {
			cleaned := CleanNovelContent(content)
			if IsValidNovelContent(cleaned) {
				return cleaned, nil
			}
			err = fmt.Errorf("crawled content failed validation check")
		}

		retryCount++
		if retryCount < maxRetries {
			time.Sleep(300 * time.Millisecond) // Retry delay
		}
	}

	return "", fmt.Errorf("failed to fetch valid content after %d retries: %v", maxRetries, err)
}
